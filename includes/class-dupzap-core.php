<?php
class DupZap_Core {

    public function __construct() {
        add_action( 'admin_action_dupzap_duplicate', [ $this, 'duplicate_post_from_action' ] );
        add_action( 'wp_ajax_dupzap_duplicate', [ $this, 'duplicate_post_from_action' ] );
    }

    public function duplicate_post_from_action() {
        check_admin_referer( 'dupzap_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( esc_html__( 'Permission denied', 'dupzap' ) );
        }
        $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
        if ( ! $post_id ) {
            wp_die( esc_html__( 'Post ID is invalid.', 'dupzap' ) );
        }

        $new_post_id = $this->clone_post( $post_id );

        if ( is_wp_error( $new_post_id ) ) {
            wp_die( esc_html( $new_post_id->get_error_message() ) );
        }

        $redirect_url = admin_url( 'post.php?post=' . $new_post_id . '&action=edit&message=cloned' );
        wp_safe_redirect( $redirect_url );
        exit;
    }

    public function clone_post( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return new WP_Error( 'post_not_found', __( 'Post not found', 'dupzap' ) );
        }

        $new_post = [
            'post_title'   => $post->post_title . ' (' . __( 'Copy', 'dupzap' ) . ')',
            'post_content' => $post->post_content,
            'post_excerpt' => $post->post_excerpt,
            'post_type'    => $post->post_type,
            'post_status'  => 'draft',
            'post_author'  => get_current_user_id(),
            'meta_input'   => [],
        ];
        $new_post_id = wp_insert_post( $new_post, true );

        if ( is_wp_error( $new_post_id ) ) {
            return $new_post_id;
        }

        $taxonomies = get_object_taxonomies( $post->post_type );
        foreach ( $taxonomies as $taxonomy ) {
            $terms = wp_get_post_terms( $post_id, $taxonomy, [ 'fields' => 'ids' ] );
            if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
                wp_set_post_terms( $new_post_id, $terms, $taxonomy );
            }
        }

        $thumbnail_id = get_post_thumbnail_id( $post_id );
        if ( $thumbnail_id ) {
            set_post_thumbnail( $new_post_id, $thumbnail_id );
        }

        $meta_keys = get_post_custom_keys( $post_id );
        if ( is_array( $meta_keys ) ) {
            foreach ( $meta_keys as $meta_key ) {
                $meta_values = get_post_custom_values( $meta_key, $post_id );
                if ( ! empty( $meta_values ) ) {
                    foreach ( $meta_values as $value ) {
                        add_post_meta( $new_post_id, $meta_key, maybe_unserialize( $value ) );
                    }
                }
            }
        }

        return $new_post_id;
    }
}
