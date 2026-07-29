<?php
/**
 * Plugin Name: Aomark for WooCommerce
 * Plugin URI: https://aomark.com/
 * Description: Theme-neutral WooCommerce catalog, product purchase, and cart widgets for Elementor.
 * Version: 1.0.0-rc.1
 * Author: Aomark Digital LLC
 * Author URI: https://aomark.com/
 * Text Domain: aomark-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce, elementor
 * WC requires at least: 8.0
 * WC tested up to: 10.9
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AOMARK_FOR_WOOCOMMERCE_VERSION', '1.0.0-rc.1' );
define( 'AOMARK_FOR_WOOCOMMERCE_FILE', __FILE__ );
define( 'AOMARK_FOR_WOOCOMMERCE_PATH', plugin_dir_path( __FILE__ ) );
define( 'AOMARK_FOR_WOOCOMMERCE_URL', plugin_dir_url( __FILE__ ) );

require_once AOMARK_FOR_WOOCOMMERCE_PATH . 'includes/class-plugin.php';

add_action( 'plugins_loaded', array( 'Aomark_For_WooCommerce_Plugin', 'instance' ), 20 );
add_action( 'before_woocommerce_init', array( 'Aomark_For_WooCommerce_Plugin', 'declare_woocommerce_compatibility' ) );
