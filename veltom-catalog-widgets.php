<?php
/**
 * Plugin Name: Veltom Catalog Widgets
 * Description: Custom Elementor AJAX WooCommerce product archive widget for the Veltom catalog.
 * Version: 1.0.17
 * Author: LinkBuilding.rs
 * Text Domain: veltom-catalog-widgets
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VELTOM_CATALOG_WIDGETS_VERSION', '1.0.17' );
define( 'VELTOM_CATALOG_WIDGETS_FILE', __FILE__ );
define( 'VELTOM_CATALOG_WIDGETS_PATH', plugin_dir_path( __FILE__ ) );
define( 'VELTOM_CATALOG_WIDGETS_URL', plugin_dir_url( __FILE__ ) );

require_once VELTOM_CATALOG_WIDGETS_PATH . 'includes/class-plugin.php';

add_action( 'plugins_loaded', array( 'Veltom_Catalog_Widgets_Plugin', 'instance' ) );
