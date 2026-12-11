<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DupZap_Core {

	/**
	 * Meta keys that are internal to WordPress (or handled separately) and must not be copied.
	 */
	const EXCLUDED_META_KEYS = array(
		'_edit_lock',
		'_edit_last',
		'_thumbnail_id',
		'_wp_old_slug',
		'_wp_old_date',
		'_wp_trash_meta_status',
		'_wp_trash_meta_time',
		'_wp_desired_post_slug',
		'_encloseme',
		'_pingme',
	);

	public function __construct() {
		add_action( 'admin_action_dupzap_duplicate', array( $this, 'duplicate_post_from_action' ) );
		add_action( 'wp_ajax_dupzap_duplicate', array( $this, 'duplicate_post_from_ajax' ) );
	}

	/**
	 * Nonce action for cloning a specific post.
	 */
	public static function nonce_action( $post_id ) {
		return 'dupzap_duplicate_' . absint( $post_id );
	}

	/**
	 * Post types that can be cloned.
	 */
	public static function get_supported_post_types() {
		$post_types = get_post_types( array( 'public' => true ) );
		unset( $post_types['attachment'] );

		return array_values( (array) apply_filters( 'dupzap_supported_post_types', array_values( $post_types ) ) );
	}

	/**
	 * Whether the current user may clone the given post.
	 *
	 * The user must be able to edit the source post (this also covers private,
	 * password-protected and other users' posts) and to create posts of that type.
	 */
	public static function user_can_clone( $post ) {
		$post = get_post( $post );
		if ( ! $post || 'auto-draft' === $post->post_status ) {
			return false;
		}

		if ( ! in_array( $post->post_type, self::get_supported_post_types(), true ) ) {
			return false;
		}

		$post_type_object = get_post_type_object( $post->post_type );
		if ( ! $post_type_object ) {
			return false;
		}

		return current_user_can( 'edit_post', $post->ID )
			&& current_user_can( $post_type_object->cap->create_posts );
	}

	/**
	 * Row action link (admin.php?action=dupzap_duplicate).
	 */
	public function duplicate_post_from_action() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( self::nonce_action( $post_id ), 'nonce' );

		$new_post_id = $this->clone_post( $post_id );
		if ( is_wp_error( $new_post_id ) ) {
			wp_die( esc_html( $new_post_id->get_error_message() ), '', array( 'response' => 403 ) );
		}

		wp_safe_redirect( $this->get_redirect_url( $new_post_id ) );
		exit;
	}

	/**
	 * "Clone and Edit" button in the edit screen meta box.
	 */
	public function duplicate_post_from_ajax() {
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		check_ajax_referer( self::nonce_action( $post_id ), 'nonce' );

		$new_post_id = $this->clone_post( $post_id );
		if ( is_wp_error( $new_post_id ) ) {
			wp_send_json_error( array( 'message' => $new_post_id->get_error_message() ), 403 );
		}

		wp_send_json_success( array( 'redirect' => $this->get_redirect_url( $new_post_id ) ) );
	}

	/**
	 * Clone a post as a draft owned by the current user.
	 *
	 * @return int|WP_Error New post ID.
	 */
	public function clone_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'post_not_found', __( 'Post not found', 'dupzap' ) );
		}

		if ( ! self::user_can_clone( $post ) ) {
			return new WP_Error( 'dupzap_forbidden', __( 'You are not allowed to clone this item.', 'dupzap' ) );
		}

		$new_post = array(
			'post_title'     => $post->post_title . ' (' . __( 'Copy', 'dupzap' ) . ')',
			'post_content'   => $post->post_content,
			'post_excerpt'   => $post->post_excerpt,
			'post_type'      => $post->post_type,
			'post_status'    => 'draft',
			'post_author'    => get_current_user_id(),
			'post_password'  => $post->post_password,
			'post_parent'    => $post->post_parent,
			'menu_order'     => $post->menu_order,
			'comment_status' => $post->comment_status,
			'ping_status'    => $post->ping_status,
		);

		// wp_insert_post() expects slashed data; without this, backslashes (e.g. "<" in block attributes) are lost.
		$new_post_id = wp_insert_post( wp_slash( $new_post ), true );
		if ( is_wp_error( $new_post_id ) ) {
			return $new_post_id;
		}

		$this->copy_terms( $post, $new_post_id );

		// Copy the featured image ID as-is (set_post_thumbnail() rejects attachments without image data).
		$thumbnail_id = (int) get_post_meta( $post->ID, '_thumbnail_id', true );
		if ( $thumbnail_id ) {
			update_post_meta( $new_post_id, '_thumbnail_id', $thumbnail_id );
		}

		$this->copy_meta( $post, $new_post_id );

		do_action( 'dupzap_post_cloned', $new_post_id, $post );

		set_transient( 'dupzap_cloned_' . get_current_user_id(), $new_post_id, MINUTE_IN_SECONDS );

		return $new_post_id;
	}

	private function copy_terms( $post, $new_post_id ) {
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				wp_set_object_terms( $new_post_id, array_map( 'intval', $terms ), $taxonomy );
			}
		}
	}

	private function copy_meta( $post, $new_post_id ) {
		$excluded = (array) apply_filters( 'dupzap_excluded_meta_keys', self::EXCLUDED_META_KEYS, $post );

		$meta = get_post_meta( $post->ID );
		if ( ! is_array( $meta ) ) {
			return;
		}

		foreach ( $meta as $meta_key => $values ) {
			if ( in_array( $meta_key, $excluded, true ) ) {
				continue;
			}
			foreach ( $values as $value ) {
				// add_post_meta() unslashes its input, so slash it first to keep backslashes intact.
				add_post_meta( $new_post_id, $meta_key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
	}

	private function get_redirect_url( $new_post_id ) {
		return admin_url( 'post.php?post=' . absint( $new_post_id ) . '&action=edit' );
	}
}
