<?php
class DupZap_Admin {
	public function __construct() {
		add_filter( 'post_row_actions',    [ $this, 'add_clone_link' ], 10, 2 );
		add_filter( 'page_row_actions',    [ $this, 'add_clone_link' ], 10, 2 );
		add_action( 'add_meta_boxes',      [ $this, 'add_clone_metabox' ] );
		add_action( 'admin_enqueue_scripts',[ $this, 'enqueue_scripts' ] );
		add_action( 'admin_notices',       [ $this, 'show_clone_notice' ] );
	}

	public function add_clone_link( $actions, $post ) {
		if ( current_user_can( 'edit_posts' ) && in_array( $post->post_type, get_post_types( [ 'public' => true ] ), true ) ) {
			$nonce               = wp_create_nonce( 'dupzap_nonce' );
			$url                 = admin_url( 'admin.php?action=dupzap_duplicate&post=' . $post->ID . '&nonce=' . $nonce );
			$actions['dupzap'] = '<a href="' . esc_url( $url ) . '" title="' . esc_attr__( 'Clone this item', 'dupzap' ) . '">' . esc_html__( 'Clone', 'dupzap' ) . '</a>';
		}
		return $actions;
	}

	public function add_clone_metabox() {
		$post_types = get_post_types( [ 'public' => true ] );
		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'dupzap-metabox',
				__( 'dupzap', 'dupzap' ),
				[ $this, 'render_clone_metabox' ],
				$post_type,
				'side',
				'high'
			);
		}
	}

	public function render_clone_metabox( $post ) {
		wp_nonce_field( 'dupzap_nonce', 'dupzap_nonce' );
		?>
		<button type="button" class="button dupzap-clone-button" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
			<?php esc_html_e( 'Clone and Edit', 'dupzap' ); ?>
		</button>
		<?php
	}

	public function enqueue_scripts( $hook ) {
		if ( in_array( $hook, [ 'post.php', 'post-new.php', 'edit.php' ], true ) ) {
			wp_enqueue_script(
				'dupzap-admin',
				DUPZAP_URL . 'js/dupzap-admin.js', 
				[ 'jquery' ], 
				DUPZAP_VERSION, 
				true
			);
			wp_localize_script(
				'dupzap-admin',
				'dupzap',
				[
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'dupzap_nonce' ),
				]
			);
		}
	}

	public function show_clone_notice() {
		if ( ! isset( $_GET['nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'dupzap_nonce' )
			|| ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$message = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : '';

		if ( 'cloned' === $message ) {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Post cloned successfully!', 'dupzap' ); ?></p>
			</div>
			<?php
		}
	}
}