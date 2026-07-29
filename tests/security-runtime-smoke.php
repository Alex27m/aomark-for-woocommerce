<?php
/**
 * Temporary local runtime smoke for descriptor security helpers.
 */

define( 'ABSPATH', __DIR__ );

class WP_Term {
	public $term_id;
	public $taxonomy;

	public function __construct( $term_id, $taxonomy ) {
		$this->term_id  = $term_id;
		$this->taxonomy = $taxonomy;
	}
}

$aomark_test_blog_id = 1;
$aomark_test_options = array(
	'home'    => 'https://example.test',
	'siteurl' => 'https://example.test/wp',
);

function __( $text ) {
	return $text;
}
function wp_parse_args( $args, $defaults ) {
	return array_merge( $defaults, $args );
}
function sanitize_text_field( $value ) {
	return trim( (string) $value );
}
function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-z0-9_-]/i', '', (string) $value ) );
}
function absint( $value ) {
	return abs( (int) $value );
}
function taxonomy_exists( $taxonomy ) {
	return in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true );
}
function is_object_in_taxonomy() {
	return true;
}
function get_taxonomies() {
	return array();
}
function esc_url_raw( $url ) {
	return (string) $url;
}
function wp_validate_redirect( $url, $fallback ) {
	return '' === $url ? $fallback : $url;
}
function wp_json_encode( $value, $flags = 0 ) {
	return json_encode( $value, $flags );
}
function wp_check_invalid_utf8( $value ) {
	return (string) $value;
}
function wp_salt() {
	return 'runtime-smoke-salt';
}
function get_current_network_id() {
	return 1;
}
function get_current_blog_id() {
	global $aomark_test_blog_id;
	return $aomark_test_blog_id;
}
function get_option( $key, $default = false ) {
	global $aomark_test_options;
	return array_key_exists( $key, $aomark_test_options ) ? $aomark_test_options[ $key ] : $default;
}
function get_term( $term_id, $taxonomy ) {
	return 7 === (int) $term_id ? new WP_Term( 7, $taxonomy ) : null;
}
function wp_unslash( $value ) {
	return stripslashes( (string) $value );
}

require dirname( __DIR__ ) . '/includes/class-catalog.php';

$large_query = array();
for ( $index = 0; $index < 40; $index++ ) {
	$large_query[ 'tracking_' . $index ] = str_repeat( '"', 500 );
}
$large_state = array();
for ( $index = 0; $index < 30; $index++ ) {
	$large_state[ 'aomark_search_scope' . $index ] = str_repeat( 'ž', 100 );
}
$settings = array(
	'taxonomy'            => 'product_cat',
	'base_term_id'         => 0,
	'catalog_url'          => 'https://example.test/shop/',
	'document_url'         => 'https://example.test/shop/',
	'passthrough_query'    => $large_query,
	'document_state_query' => $large_state,
);
foreach (
	array(
		'add_to_cart_text',
		'options_button_text',
		'details_button_text',
		'pagination_previous_text',
		'pagination_next_text',
		'search_placeholder',
		'search_button_text',
		'categories_title',
		'all_categories_label',
		'sorting_label',
		'filters_button_text',
		'empty_message',
	) as $key
) {
	$settings[ $key ] = str_repeat( '🔥', 300 );
}

$signed = Aomark_For_WooCommerce_Catalog::create_signed_descriptor( $settings );
if ( ! $signed['valid'] || strlen( $signed['descriptor'] ) > Aomark_For_WooCommerce_Catalog::MAX_DESCRIPTOR_BYTES ) {
	throw new RuntimeException( 'Descriptor bound failed.' );
}
$decoded = json_decode( $signed['descriptor'], true );
if ( $decoded['settings'] !== $signed['settings'] ) {
	throw new RuntimeException( 'SSR/AJAX settings mismatch.' );
}

$first_signature      = $signed['signature'];
$aomark_test_blog_id = 2;
$second_signature     = Aomark_For_WooCommerce_Catalog::create_signed_descriptor( $settings )['signature'];
if ( $first_signature === $second_signature ) {
	throw new RuntimeException( 'Cross-blog signature did not change.' );
}

$stale = Aomark_For_WooCommerce_Catalog::create_signed_descriptor(
	array(
		'taxonomy'     => 'product_cat',
		'base_term_id' => 999,
		'catalog_url'  => 'https://example.test/shop/',
	)
);
if ( $stale['valid'] || 999 !== $stale['settings']['base_term_id'] ) {
	throw new RuntimeException( 'Stale scope widened or remained valid.' );
}

$method = new ReflectionMethod( Aomark_For_WooCommerce_Catalog::class, 'validate_post_payload' );
$_POST  = array(
	'action'     => 'aomark_wc_catalog_query',
	'descriptor' => str_repeat( 'x', Aomark_For_WooCommerce_Catalog::MAX_POST_DESCRIPTOR_BYTES + 1 ),
);
if ( 'too_large' !== $method->invoke( null ) ) {
	throw new RuntimeException( 'Per-field POST bound failed.' );
}
$_POST['descriptor'] = 'x';
$_POST['unexpected'] = 'x';
if ( 'invalid' !== $method->invoke( null ) ) {
	throw new RuntimeException( 'POST shape guard failed.' );
}
$_POST = array(
	'action'     => str_repeat( 'a', 64 ),
	'descriptor' => str_repeat( 'd', Aomark_For_WooCommerce_Catalog::MAX_POST_DESCRIPTOR_BYTES ),
	'signature'  => str_repeat( 's', 64 ),
	'page'       => str_repeat( '1', 10 ),
	'term_id'    => str_repeat( '2', 20 ),
	'search'     => str_repeat( 'q', Aomark_For_WooCommerce_Catalog::MAX_SEARCH_BYTES ),
	'orderby'    => str_repeat( 'o', 32 ),
);
if ( 'too_large' !== $method->invoke( null ) ) {
	throw new RuntimeException( 'Aggregate parsed POST bound failed.' );
}
$_POST['descriptor'] = str_repeat( 'd', Aomark_For_WooCommerce_Catalog::MAX_DESCRIPTOR_BYTES );
if ( '' !== $method->invoke( null ) ) {
	throw new RuntimeException( 'Valid maximum descriptor/state pair exceeded the parsed POST bound.' );
}

echo "Security runtime smoke passed.\n";
