<?php
/**
 * Theme-neutral Woo archive template used only by the Stage B harness.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fixture = get_option( 'aomark_neutral_qa_fixture', array() );
$page_id = isset( $fixture['page_id'] ) ? absint( $fixture['page_id'] ) : 0;

get_header();

echo '<main id="primary" class="site-main aomark-neutral-qa-archive">';
if ( $page_id > 0 ) {
	echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
echo '</main>';

get_footer();
