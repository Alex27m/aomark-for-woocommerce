<?php
/**
 * Plugin Name: Aomark Neutral Archive QA Harness
 * Description: Renders the disposable Elementor fixture on real Woo archives.
 *
 * Test-only MU plugin. Excluded from the Aomark release ZIP.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'template_include',
	static function ( $template ) {
		$is_shop_archive = function_exists( 'is_shop' ) && is_shop();
		$is_product_taxonomy_archive = function_exists( 'is_product_taxonomy' ) && is_product_taxonomy();
		if ( ! $is_shop_archive && ! $is_product_taxonomy_archive ) {
			return $template;
		}

		$fixture = get_option( 'aomark_neutral_qa_fixture', array() );
		if (
			empty( $fixture['page_id'] )
			|| ! did_action( 'elementor/loaded' )
		) {
			return $template;
		}

		return __DIR__ . '/aomark-neutral-harness/archive-template.php';
	},
	PHP_INT_MAX
);
