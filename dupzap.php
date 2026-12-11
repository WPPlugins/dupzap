<?php
/**
 * Plugin Name: DupZap
 * Description: A plugin that duplicates pages in an instant.
 * Version: 1.0.2
 * Author: grooveline
 * Author URI: https://inexio.jp
 * Text Domain: dupzap
 * Domain Path: /languages
 * Requires at least: 6.2
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DUPZAP_VERSION', '1.0.2' );
define( 'DUPZAP_PATH', plugin_dir_path( __FILE__ ) );
define( 'DUPZAP_URL', plugin_dir_url( __FILE__ ) );

require_once DUPZAP_PATH . 'includes/class-dupzap-core.php';
require_once DUPZAP_PATH . 'includes/class-dupzap-admin.php';

function dupzap_load_textdomain() {
    load_plugin_textdomain( 'dupzap', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'dupzap_load_textdomain' );

function dupzap_init() {
    if ( ! is_admin() ) {
        return;
    }
    new DupZap_Core();
    new DupZap_Admin();
}
add_action( 'plugins_loaded', 'dupzap_init' );
