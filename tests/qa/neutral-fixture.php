<?php
/**
 * Deterministic, disposable WordPress Playground fixture for Stage B QA.
 *
 * This file is deliberately excluded from the release ZIP.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

if (
	! class_exists( 'WooCommerce' )
	|| ! class_exists( 'WC_Product_Simple' )
	|| ! did_action( 'elementor/loaded' )
) {
	throw new RuntimeException( 'Neutral QA dependencies did not load.' );
}

if ( class_exists( 'WC_Install' ) ) {
	WC_Install::create_pages();
}

// WooCommerce enables Coming Soon on fresh installs; QA needs public archives.
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
update_option(
	'woocommerce_permalinks',
	array(
		'product_base'   => '/product',
		'category_base'  => '/product-category',
		'tag_base'       => '/product-tag',
		'attribute_base' => '',
	)
);

$fixture_term = static function ( $name, $slug, $description, $parent = 0 ) {
	$existing = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $existing instanceof WP_Term ) {
		return (int) $existing->term_id;
	}

	$created = wp_insert_term(
		$name,
		'product_cat',
		array(
			'slug'        => $slug,
			'description' => $description,
			'parent'      => absint( $parent ),
		)
	);
	if ( is_wp_error( $created ) ) {
		throw new RuntimeException( $created->get_error_message() );
	}

	return (int) $created['term_id'];
};

$parent_term_id = $fixture_term(
	'Neutral Parent',
	'neutral-parent',
	'<p>Neutral parent archive description with <strong>safe formatting</strong>.</p>'
);
$child_term_id  = $fixture_term(
	'Neutral Child',
	'neutral-child',
	'<p>Neutral child archive description used by AJAX and deep-link checks.</p>',
	$parent_term_id
);

$fixture_product_ids = array();

$simple = new WC_Product_Simple();
$simple->set_name( 'Neutral Simple Product' );
$simple->set_slug( 'neutral-simple-product' );
$simple->set_status( 'publish' );
$simple->set_catalog_visibility( 'visible' );
$simple->set_sku( 'AOM-NEUTRAL-SIMPLE' );
$simple->set_regular_price( '24.00' );
$simple->set_sale_price( '19.00' );
$simple->set_manage_stock( true );
$simple->set_stock_quantity( 12 );
$simple->set_stock_status( 'instock' );
$simple->set_short_description( 'A theme-neutral simple product fixture.' );
$simple_id = $simple->save();
wp_set_object_terms( $simple_id, array( $child_term_id ), 'product_cat' );
$fixture_product_ids[] = $simple_id;

$second_simple = new WC_Product_Simple();
$second_simple->set_name( 'Neutral Second Product With A Deliberately Long Responsive Title' );
$second_simple->set_slug( 'neutral-second-responsive-product' );
$second_simple->set_status( 'publish' );
$second_simple->set_catalog_visibility( 'visible' );
$second_simple->set_sku( 'AOM-NEUTRAL-SECOND' );
$second_simple->set_regular_price( '7.50' );
$second_simple->set_stock_status( 'instock' );
$second_simple->set_short_description( 'Long-title and missing-image reflow fixture.' );
$second_simple_id = $second_simple->save();
wp_set_object_terms( $second_simple_id, array( $parent_term_id ), 'product_cat' );
$fixture_product_ids[] = $second_simple_id;

$out_of_stock = new WC_Product_Simple();
$out_of_stock->set_name( 'Neutral Out Of Stock Product' );
$out_of_stock->set_slug( 'neutral-out-of-stock-product' );
$out_of_stock->set_status( 'publish' );
$out_of_stock->set_catalog_visibility( 'visible' );
$out_of_stock->set_sku( 'AOM-NEUTRAL-OOS' );
$out_of_stock->set_regular_price( '15.00' );
$out_of_stock->set_stock_status( 'outofstock' );
$out_of_stock->set_short_description( 'Unavailable-product behavior fixture.' );
$out_of_stock_id = $out_of_stock->save();
wp_set_object_terms( $out_of_stock_id, array( $child_term_id ), 'product_cat' );
$fixture_product_ids[] = $out_of_stock_id;

$variable = new WC_Product_Variable();
$variable->set_name( 'Neutral Variable Product' );
$variable->set_slug( 'neutral-variable-product' );
$variable->set_status( 'publish' );
$variable->set_catalog_visibility( 'visible' );
$variable->set_sku( 'AOM-NEUTRAL-VARIABLE' );
$variable->set_short_description( 'A two-option variable product fixture.' );

$size_attribute = new WC_Product_Attribute();
$size_attribute->set_id( 0 );
$size_attribute->set_name( 'Size' );
$size_attribute->set_options( array( 'Small', 'Large' ) );
$size_attribute->set_position( 0 );
$size_attribute->set_visible( true );
$size_attribute->set_variation( true );
$variable->set_attributes( array( $size_attribute ) );
$variable_id = $variable->save();
wp_set_object_terms( $variable_id, array( $child_term_id ), 'product_cat' );

foreach (
	array(
		'Small' => '31.00',
		'Large' => '42.00',
	) as $size => $price
) {
	$variation = new WC_Product_Variation();
	$variation->set_parent_id( $variable_id );
	$variation->set_attributes( array( 'size' => $size ) );
	$variation->set_regular_price( $price );
	$variation->set_manage_stock( true );
	$variation->set_stock_quantity( 5 );
	$variation->set_stock_status( 'instock' );
	$variation->set_status( 'publish' );
	$variation->save();
}
WC_Product_Variable::sync( $variable_id );
wc_delete_product_transients( $variable_id );
$fixture_product_ids[] = $variable_id;

$external = new WC_Product_External();
$external->set_name( 'Neutral External Product' );
$external->set_slug( 'neutral-external-product' );
$external->set_status( 'publish' );
$external->set_catalog_visibility( 'visible' );
$external->set_sku( 'AOM-NEUTRAL-EXTERNAL' );
$external->set_regular_price( '11.00' );
$external->set_product_url( 'https://example.com/neutral-product' );
$external->set_button_text( 'View external offer' );
$external_id = $external->save();
wp_set_object_terms( $external_id, array( $parent_term_id ), 'product_cat' );
$fixture_product_ids[] = $external_id;

$grouped = new WC_Product_Grouped();
$grouped->set_name( 'Neutral Grouped Product' );
$grouped->set_slug( 'neutral-grouped-product' );
$grouped->set_status( 'publish' );
$grouped->set_catalog_visibility( 'visible' );
$grouped->set_sku( 'AOM-NEUTRAL-GROUPED' );
$grouped->set_children( array( $simple_id, $second_simple_id ) );
$grouped_id = $grouped->save();
wp_set_object_terms( $grouped_id, array( $parent_term_id ), 'product_cat' );
$fixture_product_ids[] = $grouped_id;

/*
 * Keep the functional dataset large enough to exercise numbered pagination,
 * edge/window behavior, and direct deep links independently of the six
 * product-type fixtures above.
 */
for ( $fixture_index = 1; $fixture_index <= 30; $fixture_index++ ) {
	$pagination_product = new WC_Product_Simple();
	$pagination_product->set_name( sprintf( 'Neutral Pagination Product %02d', $fixture_index ) );
	$pagination_product->set_slug( sprintf( 'neutral-pagination-product-%02d', $fixture_index ) );
	$pagination_product->set_status( 'publish' );
	$pagination_product->set_catalog_visibility( 'visible' );
	$pagination_product->set_sku( sprintf( 'AOM-NEUTRAL-PAGE-%02d', $fixture_index ) );
	$pagination_product->set_regular_price( (string) ( 50 + $fixture_index ) );
	$pagination_product->set_stock_status( 'instock' );
	$pagination_product->set_short_description( 'Deterministic numbered-pagination fixture.' );
	$pagination_product_id = $pagination_product->save();
	wp_set_object_terms(
		$pagination_product_id,
		array( 0 === $fixture_index % 2 ? $child_term_id : $parent_term_id ),
		'product_cat'
	);
	$fixture_product_ids[] = $pagination_product_id;
}

$hidden = new WC_Product_Simple();
$hidden->set_name( 'Neutral Hidden Product' );
$hidden->set_slug( 'neutral-hidden-product' );
$hidden->set_status( 'publish' );
$hidden->set_catalog_visibility( 'hidden' );
$hidden->set_sku( 'AOM-NEUTRAL-HIDDEN' );
$hidden->set_regular_price( '999.00' );
$hidden->set_stock_status( 'instock' );
$hidden_id = $hidden->save();
wp_set_object_terms( $hidden_id, array( $child_term_id ), 'product_cat' );

$draft = new WC_Product_Simple();
$draft->set_name( 'Neutral Draft Product' );
$draft->set_slug( 'neutral-draft-product' );
$draft->set_status( 'draft' );
$draft->set_catalog_visibility( 'visible' );
$draft->set_sku( 'AOM-NEUTRAL-DRAFT' );
$draft->set_regular_price( '888.00' );
$draft->set_stock_status( 'instock' );
$draft_id = $draft->save();
wp_set_object_terms( $draft_id, array( $child_term_id ), 'product_cat' );

$shop_page_id = wc_get_page_id( 'shop' );
if ( $shop_page_id > 0 ) {
	wp_update_post(
		array(
			'ID'           => $shop_page_id,
			'post_content' => '<p>Neutral shop archive description for the Stage B fixture.</p>',
		)
	);
}

$page = get_page_by_path( 'aomark-neutral-qa' );
if ( $page instanceof WP_Post ) {
	$page_id = (int) $page->ID;
} else {
	$page_id = wp_insert_post(
		array(
			'post_title'   => 'Aomark Neutral QA',
			'post_name'    => 'aomark-neutral-qa',
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => '',
		),
		true
	);
	if ( is_wp_error( $page_id ) ) {
		throw new RuntimeException( $page_id->get_error_message() );
	}
}

$elementor_data = array(
	array(
		'id'       => 'aomarkneutralroot',
		'elType'   => 'container',
		'settings' => array(
			'content_width' => 'boxed',
		),
		'elements' => array(
			array(
				'id'         => 'aomarkcatalogone',
				'elType'     => 'widget',
				'widgetType' => 'aomark_wc_product_catalog',
				'settings'   => array(
					'taxonomy'                => 'product_cat',
					'base_term_id'            => 0,
					'products_per_page'       => 3,
					'columns'                 => 3,
					'columns_tablet'          => 2,
					'columns_mobile'          => 1,
					'show_archive_title'      => 'yes',
					'show_search'             => 'yes',
					'show_search_button'      => 'yes',
					'show_categories'         => 'yes',
					'show_category_count'     => 'yes',
					'show_result_count'       => 'yes',
					'show_sorting'            => 'yes',
					'show_pagination'         => 'yes',
					'show_archive_description' => 'yes',
					'show_image'              => 'yes',
					'show_sale_badge'         => 'yes',
					'show_taxonomy'           => 'yes',
					'show_title'              => 'yes',
					'show_excerpt'            => 'yes',
					'show_price'              => 'yes',
					'show_stock_status'       => 'yes',
					'show_add_to_cart'        => 'yes',
					'show_details_button'     => 'yes',
				),
				'elements'   => array(),
			),
			array(
				'id'         => 'aomarkcartbutton',
				'elType'     => 'widget',
				'widgetType' => 'aomark_wc_cart_button',
				'settings'   => array(
					'label'       => 'Neutral QA cart',
					'show_label'  => 'yes',
					'show_icon'   => 'yes',
					'show_count'  => 'yes',
					'destination' => 'cart',
				),
				'elements'   => array(),
			),
			array(
				'id'         => 'aomarksimplebuy',
				'elType'     => 'widget',
				'widgetType' => 'aomark_wc_product_purchase',
				'settings'   => array(
					'product_source'    => 'manual',
					'product_id'        => $simple_id,
					'show_title'        => 'yes',
					'show_price'        => 'yes',
					'show_excerpt'      => 'yes',
					'show_stock'        => 'yes',
					'show_purchase_form' => 'yes',
				),
				'elements'   => array(),
			),
			array(
				'id'         => 'aomarkvariablebuy',
				'elType'     => 'widget',
				'widgetType' => 'aomark_wc_product_purchase',
				'settings'   => array(
					'product_source'    => 'manual',
					'product_id'        => $variable_id,
					'show_title'        => 'yes',
					'show_price'        => 'yes',
					'show_excerpt'      => 'yes',
					'show_stock'        => 'yes',
					'show_purchase_form' => 'yes',
				),
				'elements'   => array(),
			),
			array(
				'id'         => 'aomarkcatalogtwo',
				'elType'     => 'widget',
				'widgetType' => 'aomark_wc_product_catalog',
				'settings'   => array(
					'taxonomy'            => 'product_cat',
					'base_term_id'        => $parent_term_id,
					'products_per_page'   => 2,
					'columns'             => 2,
					'columns_tablet'      => 2,
					'columns_mobile'      => 1,
					'show_archive_title'  => 'yes',
					'show_search'         => '',
					'show_categories'     => '',
					'show_result_count'   => 'yes',
					'show_sorting'        => '',
					'show_pagination'     => 'yes',
					'pagination_previous_text' => 'Back',
					'pagination_next_text' => 'Forward',
					'pagination_mid_size' => 0,
					'pagination_end_size' => 2,
					'show_archive_description' => 'yes',
					'archive_description_position' => 'before_products',
					'show_add_to_cart'    => '',
					'show_details_button' => 'yes',
					'product_link_target' => 'new_window',
					'card_background_color' => '#f4f6f8',
				),
				'elements'   => array(),
			),
		),
	)
);

update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
update_post_meta( $page_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
update_post_meta( $page_id, '_elementor_page_settings', array() );
update_post_meta( $page_id, '_wp_page_template', 'elementor_canvas' );
update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( $elementor_data ) ) );

if ( isset( \Elementor\Plugin::$instance->files_manager ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}

$harness_files = array(
	'neutral-archive-harness.php'  => 'aomark-neutral-archive-harness.php',
	'neutral-archive-template.php' => 'aomark-neutral-harness/archive-template.php',
);
wp_mkdir_p( WPMU_PLUGIN_DIR );
wp_mkdir_p( WPMU_PLUGIN_DIR . '/aomark-neutral-harness' );
foreach ( $harness_files as $source => $destination ) {
	if ( ! copy( __DIR__ . '/' . $source, WPMU_PLUGIN_DIR . '/' . $destination ) ) {
		throw new RuntimeException( 'Could not install the neutral archive QA harness.' );
	}
}

flush_rewrite_rules();

update_option(
	'aomark_neutral_qa_fixture',
	array(
		'version'      => 1,
		'page_id'      => $page_id,
		'simple_id'    => $simple_id,
		'variable_id'  => $variable_id,
		'grouped_id'   => $grouped_id,
		'external_id'  => $external_id,
		'hidden_id'    => $hidden_id,
		'draft_id'     => $draft_id,
		'term_id'      => $parent_term_id,
		'child_term_id' => $child_term_id,
		'catalog_ids'  => $fixture_product_ids,
	)
);

echo wp_json_encode(
	array(
		'page_id'      => $page_id,
		'simple_id'    => $simple_id,
		'variable_id'  => $variable_id,
		'visible_count' => count( $fixture_product_ids ),
	)
);
