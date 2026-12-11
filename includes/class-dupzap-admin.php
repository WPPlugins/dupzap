<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DupZap_Admin {

	public function __construct() {
		add_filter( 'post_row_actions', array( $this, 'add_clone_link' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'add_clone_link' ), 10, 2 );
		add_action( 'add_meta_boxes', array( $this, 'add_clone_metabox' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_notices', array( $this, 'show_clone_notice' ) );
	}

	public function add_clone_link( $actions, $post ) {
		if ( DupZap_Core::user_can_clone( $post ) ) {
			$url = add_query_arg(
				array(
					'action' => 'dupzap_duplicate',
					'post'   => $post->ID,
					'nonce'  => wp_create_nonce( DupZap_Core::nonce_action( $post->ID ) ),
				),
				admin_url( 'admin.php' )
			);
			$actions['dupzap'] = '<a href="' . esc_url( $url ) . '" title="' . esc_attr__( 'Clone this item', 'dupzap' ) . '">' . esc_html__( 'Clone', 'dupzap' ) . '</a>';
		}
		return $actions;
	}

	public function add_clone_metabox( $post_type, $post = null ) {
		if ( ! $post instanceof WP_Post || ! DupZap_Core::user_can_clone( $post ) ) {
			return;
		}
		add_meta_box(
			'dupzap-metabox',
			__( 'dupzap', 'dupzap' ),
			array( $this, 'render_clone_metabox' ),
			$post_type,
			'side',
			'high'
		);
	}

	public function render_clone_metabox( $post ) {
		?>
		<button type="button" class="button dupzap-clone-button"
			data-post-id="<?php echo esc_attr( $post->ID ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( DupZap_Core::nonce_action( $post->ID ) ) ); ?>">
			<?php esc_html_e( 'Clone and Edit', 'dupzap' ); ?>
		</button>
		<?php
	}

	public function enqueue_scripts( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_script(
			'dupzap-admin',
			DUPZAP_URL . 'js/dupzap-admin.js',
			array( 'jquery' ),
			DUPZAP_VERSION,
			true
		);
		wp_localize_script(
			'dupzap-admin',
			'dupzap',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'i18n'     => array(
					'cloning' => __( 'Cloning…', 'dupzap' ),
					'button'  => __( 'Clone and Edit', 'dupzap' ),
					'failed'  => __( 'Failed to clone post.', 'dupzap' ),
				),
			)
		);
	}

	/**
	 * Show a success notice once, on the edit screen of the post that was just created.
	 */
	public function show_clone_notice() {
		$key       = 'dupzap_cloned_' . get_current_user_id();
		$cloned_id = (int) get_transient( $key );
		if ( ! $cloned_id ) {
			return;
		}

		$screen  = get_current_screen();
		$current = get_post();
		if ( ! $screen || 'post' !== $screen->base || ! $current || (int) $current->ID !== $cloned_id ) {
			return;
		}

		delete_transient( $key );
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Post cloned successfully!', 'dupzap' ); ?></p>
		</div>
		<?php
	}
}
