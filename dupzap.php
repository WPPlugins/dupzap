<?php
/**
 * Plugin Name: DupZap
 * Description: A plugin that duplicates pages in an instant.
 * Version: 1.0.1
 * Author: grooveline
 * Author URI: https://inexio.jp
 * Text Domain: dupzap
 * Domain Path: /languages
 * Requires at least: 6.2
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DUPZAP_VERSION', '1.0.1' );
define( 'DUPZAP_PATH', plugin_dir_path( __FILE__ ) );
define( 'DUPZAP_URL', plugin_dir_url( __FILE__ ) );

require_once DUPZAP_PATH . 'includes/class-dupzap-core.php';
require_once DUPZAP_PATH . 'includes/class-dupzap-admin.php';

$dupzap_core_instance = null;

function dupzap_init() {
    global $dupzap_core_instance;
    $dupzap_core_instance = new DupZap_Core();

    if ( is_admin() ) {
        new DupZap_Admin();
    }
}
add_action( 'plugins_loaded', 'dupzap_init' );

add_action( 'wp_ajax_dupzap_duplicate', function() {
    global $dupzap_core_instance;

    check_ajax_referer( 'dupzap_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( [ 'message' => esc_html__( 'Permission denied', 'dupzap' ) ] );
    }

    $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

    if ( ! $post_id ) {
        wp_send_json_error( [ 'message' => esc_html__( 'Invalid post ID.', 'dupzap' ) ] );
    }

    $new_post_id = $dupzap_core_instance->clone_post( $post_id );

    if ( is_wp_error( $new_post_id ) ) {
        wp_send_json_error( [ 'message' => esc_html( $new_post_id->get_error_message() ) ] );
    }

    wp_send_json_success( [
        'redirect' => admin_url( 'post.php?post=' . $new_post_id . '&action=edit&message=cloned' ),
    ] );
} );
