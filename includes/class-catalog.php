<?php
/**
 * Secure catalog querying, rendering, URLs, and filter controls.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Catalog service shared by the Elementor widget and public read-only AJAX.
 */
class Aomark_For_WooCommerce_Catalog {
	const MAX_DESCRIPTOR_BYTES   = 16384;
	const MAX_POST_DESCRIPTOR_BYTES = 16896;
	const MAX_REQUEST_BYTES      = 65536;
	const MAX_PARSED_POST_BYTES  = 17200;
	const MAX_POST_FIELDS        = 7;
	const MAX_PRODUCTS_PAGE      = 48;
	const MAX_PAGE               = 1000;
	const MAX_SEARCH_LENGTH      = 100;
	const MAX_SEARCH_BYTES       = 400;
	const MAX_LABEL_LENGTH       = 240;
	const MAX_LABEL_BYTES        = 256;
	const MAX_CATALOG_URL        = 2048;
	const MAX_PASSTHROUGH_ARGS   = 16;
	const MAX_PASSTHROUGH_BYTES  = 2048;
	const MAX_QUERY_KEY_LENGTH   = 64;
	const MAX_QUERY_VALUE_LENGTH = 256;
	const MAX_QUERY_VALUE_BYTES  = 256;
	const MAX_URL_SCOPE_LENGTH    = 24;
	const MAX_DOCUMENT_STATE_ARGS = 24;
	const MAX_DOCUMENT_STATE_BYTES = 2048;
	const PAGE_QUERY_KEY         = 'aomark_page';
	const SEARCH_QUERY_KEY       = 'aomark_search';
	const ORDERBY_QUERY_KEY      = 'orderby';
	const TERM_QUERY_KEY         = 'aomark_term';

	/**
	 * Search text used by the scoped posts_clauses callback.
	 *
	 * @var string
	 */
	private static $active_search = '';

	/**
	 * Temporary settings used only while WooCommerce renders a loop action.
	 *
	 * @var array
	 */
	private static $loop_action_settings = array();

	/**
	 * Settings for a catalog that actually rendered and claimed this archive.
	 *
	 * Core can build the document title before Elementor renders. In that case no
	 * owner has been proven and the title filter deliberately remains a no-op.
	 *
	 * @var array|null
	 */
	private static $document_title_owner_settings = null;

	/**
	 * Register public and authenticated AJAX routes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_aomark_wc_catalog_query', array( __CLASS__, 'handle_query' ) );
		add_action( 'wp_ajax_nopriv_aomark_wc_catalog_query', array( __CLASS__, 'handle_query' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'filter_document_title_parts' ) );
	}

	/**
	 * Functional defaults. Presentation remains in Elementor/CSS controls.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'taxonomy'                     => 'product_cat',
			'base_term_id'                  => 0,
			'catalog_url'                   => '',
			'document_url'                  => '',
			'document_state_query'          => array(),
			'url_scope'                     => '',
			'passthrough_query'             => array(),
			'products_per_page'             => 12,
			'default_orderby'               => 'menu_order',
			'hide_out_of_stock'             => 'inherit',
			'category_depth'                => 3,
			'category_limit'                => 200,
			'show_search'                   => true,
			'show_search_button'            => true,
			'show_categories'               => true,
			'show_category_count'           => true,
			'show_result_count'             => true,
			'show_sorting'                  => true,
			'show_pagination'               => true,
			'pagination_previous_text'      => __( 'Previous', 'aomark-for-woocommerce' ),
			'pagination_next_text'          => __( 'Next', 'aomark-for-woocommerce' ),
			'pagination_mid_size'           => 1,
			'pagination_end_size'           => 1,
			'show_archive_description'      => true,
			'archive_description_position'  => 'after_products',
			'show_image'                    => true,
			'show_taxonomy'                 => true,
			'show_title'                    => true,
			'show_excerpt'                  => true,
			'show_price'                    => true,
			'show_sale_badge'               => true,
			'show_stock_status'             => false,
			'show_add_to_cart'              => true,
			'show_details_button'           => true,
			'product_link_target'            => 'same_window',
			'add_to_cart_text'              => '',
			'options_button_text'            => '',
			'details_button_text'            => __( 'View product', 'aomark-for-woocommerce' ),
			'excerpt_words'                 => 18,
			'search_placeholder'            => __( 'Search products', 'aomark-for-woocommerce' ),
			'search_button_text'             => __( 'Search', 'aomark-for-woocommerce' ),
			'categories_title'              => __( 'Categories', 'aomark-for-woocommerce' ),
			'all_categories_label'           => __( 'All products', 'aomark-for-woocommerce' ),
			'sorting_label'                  => __( 'Sort by', 'aomark-for-woocommerce' ),
			'filters_button_text'            => __( 'Filters', 'aomark-for-woocommerce' ),
			'empty_message'                  => __( 'No products matched your filters.', 'aomark-for-woocommerce' ),
			'mobile_breakpoint'              => 767,
		);
	}

	/**
	 * Validate the functional settings accepted by the public query endpoint.
	 *
	 * @param mixed $settings Raw settings.
	 * @return array
	 */
	public static function sanitize_settings( $settings ) {
		$defaults = self::default_settings();
		$settings = is_array( $settings ) ? array_intersect_key( $settings, $defaults ) : array();
		$settings = wp_parse_args( $settings, $defaults );

		$boolean_keys = array(
			'show_search',
			'show_search_button',
			'show_categories',
			'show_category_count',
			'show_result_count',
			'show_sorting',
			'show_pagination',
			'show_archive_description',
			'show_image',
			'show_taxonomy',
			'show_title',
			'show_excerpt',
			'show_price',
			'show_sale_badge',
			'show_stock_status',
			'show_add_to_cart',
			'show_details_button',
		);

		foreach ( $boolean_keys as $key ) {
			$settings[ $key ] = self::to_bool( $settings[ $key ] );
		}

		$text_keys = array(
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
		);

		foreach ( $text_keys as $key ) {
			$value            = is_scalar( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
			$settings[ $key ] = self::truncate_text_bytes(
				self::truncate_text( sanitize_text_field( $value ), self::MAX_LABEL_LENGTH ),
				self::MAX_LABEL_BYTES
			);
		}
		if ( '' === $settings['pagination_previous_text'] ) {
			$settings['pagination_previous_text'] = self::truncate_text_bytes(
				self::truncate_text( sanitize_text_field( $defaults['pagination_previous_text'] ), self::MAX_LABEL_LENGTH ),
				self::MAX_LABEL_BYTES
			);
		}
		if ( '' === $settings['pagination_next_text'] ) {
			$settings['pagination_next_text'] = self::truncate_text_bytes(
				self::truncate_text( sanitize_text_field( $defaults['pagination_next_text'] ), self::MAX_LABEL_LENGTH ),
				self::MAX_LABEL_BYTES
			);
		}

		$settings['taxonomy']          = self::sanitize_product_taxonomy( $settings['taxonomy'] );
		$settings['url_scope']         = substr(
			sanitize_key( is_scalar( $settings['url_scope'] ) ? (string) $settings['url_scope'] : '' ),
			0,
			self::MAX_URL_SCOPE_LENGTH
		);
		$settings['document_state_query'] = self::sanitize_document_state_query( $settings['document_state_query'] );
		$settings['passthrough_query'] = self::sanitize_passthrough_query( $settings['passthrough_query'] );
		$settings['base_term_id']      = absint( $settings['base_term_id'] );
		$settings['products_per_page'] = max( 1, min( self::MAX_PRODUCTS_PAGE, absint( $settings['products_per_page'] ) ) );
		$settings['excerpt_words']    = max( 0, min( 80, absint( $settings['excerpt_words'] ) ) );
		$settings['category_depth']   = max( 1, min( 5, absint( $settings['category_depth'] ) ) );
		$settings['category_limit']   = max( 1, min( 500, absint( $settings['category_limit'] ) ) );
		$settings['pagination_mid_size'] = max( 0, min( 3, absint( $settings['pagination_mid_size'] ) ) );
		$settings['pagination_end_size'] = max( 1, min( 3, absint( $settings['pagination_end_size'] ) ) );
		$settings['mobile_breakpoint'] = max( 320, min( 1200, absint( $settings['mobile_breakpoint'] ) ) );
		$settings['default_orderby']  = self::sanitize_orderby( $settings['default_orderby'] );
		$settings['hide_out_of_stock'] = in_array( $settings['hide_out_of_stock'], array( 'inherit', 'yes', 'no' ), true )
			? $settings['hide_out_of_stock']
			: 'inherit';
		$settings['archive_description_position'] = in_array( $settings['archive_description_position'], array( 'before_products', 'after_products' ), true )
			? $settings['archive_description_position']
			: 'after_products';
		$settings['product_link_target'] = in_array( $settings['product_link_target'], array( 'same_window', 'new_window' ), true )
			? $settings['product_link_target']
			: 'same_window';

		$catalog_url = is_scalar( $settings['catalog_url'] ) ? (string) $settings['catalog_url'] : '';
		$catalog_url = esc_url_raw( self::truncate_text_bytes( $catalog_url, self::MAX_CATALOG_URL ) );
		if ( '' === $catalog_url ) {
			$catalog_url = self::get_shop_url();
		}
		$settings['catalog_url'] = $catalog_url;

		$document_url = is_scalar( $settings['document_url'] ) ? (string) $settings['document_url'] : '';
		$document_url = esc_url_raw( self::truncate_text_bytes( $document_url, self::MAX_CATALOG_URL ) );
		if ( '' === $document_url ) {
			$document_url = $catalog_url;
		}
		$settings['document_url'] = wp_validate_redirect( $document_url, $catalog_url );

		return $settings;
	}

	/**
	 * Resolve an Elementor widget's archive context into immutable query settings.
	 *
	 * @param array $widget_settings Elementor settings.
	 * @return array
	 */
	public static function resolve_widget_settings( $widget_settings ) {
		$raw_taxonomy = isset( $widget_settings['taxonomy'] ) && is_scalar( $widget_settings['taxonomy'] )
			? sanitize_key( (string) $widget_settings['taxonomy'] )
			: 'auto';
		$queried      = get_queried_object();
		$is_product_taxonomy_archive = $queried instanceof WP_Term
			&& self::is_product_taxonomy( $queried->taxonomy );

		$taxonomy = 'auto' === $raw_taxonomy && $is_product_taxonomy_archive
			? $queried->taxonomy
			: self::sanitize_product_taxonomy( $raw_taxonomy );

		$base_term_id = isset( $widget_settings['base_term_id'] ) ? absint( $widget_settings['base_term_id'] ) : 0;
		if ( 'auto' === $raw_taxonomy && $is_product_taxonomy_archive ) {
			if ( is_taxonomy_hierarchical( $taxonomy ) ) {
				$ancestors    = array_reverse( array_map( 'absint', get_ancestors( $queried->term_id, $taxonomy, 'taxonomy' ) ) );
				$base_term_id = ! empty( $ancestors ) ? reset( $ancestors ) : absint( $queried->term_id );
			} else {
				// Flat archive terms have no stable taxonomy-root URL. Keep auto mode
				// scoped to the current real term; manual mode can expose all siblings.
				$base_term_id = absint( $queried->term_id );
			}
		}

		$catalog_url = '';
		if ( $base_term_id > 0 ) {
			$term_link = get_term_link( $base_term_id, $taxonomy );
			if ( ! is_wp_error( $term_link ) ) {
				$catalog_url = $term_link;
			}
		}

		if ( '' === $catalog_url ) {
			$catalog_url = self::get_shop_url();
		}

		$settings = array(
			'taxonomy'                     => $taxonomy,
			'base_term_id'                  => $base_term_id,
			'catalog_url'                   => $catalog_url,
			'document_url'                  => self::get_current_document_url(),
			'document_state_query'          => self::capture_document_state_query(),
			'url_scope'                     => '',
			'passthrough_query'             => self::capture_passthrough_query(),
			'products_per_page'             => isset( $widget_settings['products_per_page'] ) ? $widget_settings['products_per_page'] : 12,
			'default_orderby'               => isset( $widget_settings['default_orderby'] ) ? $widget_settings['default_orderby'] : 'menu_order',
			'hide_out_of_stock'             => isset( $widget_settings['hide_out_of_stock'] ) ? $widget_settings['hide_out_of_stock'] : 'inherit',
			'category_depth'                => isset( $widget_settings['category_depth'] ) ? $widget_settings['category_depth'] : 3,
			'show_search'                   => isset( $widget_settings['show_search'] ) ? $widget_settings['show_search'] : 'yes',
			'show_search_button'            => isset( $widget_settings['show_search_button'] ) ? $widget_settings['show_search_button'] : 'yes',
			'show_categories'               => isset( $widget_settings['show_categories'] ) ? $widget_settings['show_categories'] : 'yes',
			'show_category_count'           => isset( $widget_settings['show_category_count'] ) ? $widget_settings['show_category_count'] : 'yes',
			'show_result_count'             => isset( $widget_settings['show_result_count'] ) ? $widget_settings['show_result_count'] : 'yes',
			'show_sorting'                  => isset( $widget_settings['show_sorting'] ) ? $widget_settings['show_sorting'] : 'yes',
			'show_pagination'               => isset( $widget_settings['show_pagination'] ) ? $widget_settings['show_pagination'] : 'yes',
			'pagination_previous_text'      => isset( $widget_settings['pagination_previous_text'] ) ? $widget_settings['pagination_previous_text'] : __( 'Previous', 'aomark-for-woocommerce' ),
			'pagination_next_text'          => isset( $widget_settings['pagination_next_text'] ) ? $widget_settings['pagination_next_text'] : __( 'Next', 'aomark-for-woocommerce' ),
			'pagination_mid_size'           => isset( $widget_settings['pagination_mid_size'] ) ? $widget_settings['pagination_mid_size'] : 1,
			'pagination_end_size'           => isset( $widget_settings['pagination_end_size'] ) ? $widget_settings['pagination_end_size'] : 1,
			'show_archive_description'      => isset( $widget_settings['show_archive_description'] ) ? $widget_settings['show_archive_description'] : 'yes',
			'archive_description_position'  => isset( $widget_settings['archive_description_position'] ) ? $widget_settings['archive_description_position'] : 'after_products',
			'show_image'                    => isset( $widget_settings['show_image'] ) ? $widget_settings['show_image'] : 'yes',
			'show_taxonomy'                 => isset( $widget_settings['show_taxonomy'] ) ? $widget_settings['show_taxonomy'] : 'yes',
			'show_title'                    => isset( $widget_settings['show_title'] ) ? $widget_settings['show_title'] : 'yes',
			'show_excerpt'                  => isset( $widget_settings['show_excerpt'] ) ? $widget_settings['show_excerpt'] : 'yes',
			'show_price'                    => isset( $widget_settings['show_price'] ) ? $widget_settings['show_price'] : 'yes',
			'show_sale_badge'               => isset( $widget_settings['show_sale_badge'] ) ? $widget_settings['show_sale_badge'] : 'yes',
			'show_stock_status'             => isset( $widget_settings['show_stock_status'] ) ? $widget_settings['show_stock_status'] : '',
			'show_add_to_cart'              => isset( $widget_settings['show_add_to_cart'] ) ? $widget_settings['show_add_to_cart'] : 'yes',
			'show_details_button'           => isset( $widget_settings['show_details_button'] ) ? $widget_settings['show_details_button'] : 'yes',
			'product_link_target'            => isset( $widget_settings['product_link_target'] ) ? $widget_settings['product_link_target'] : 'same_window',
			'add_to_cart_text'              => isset( $widget_settings['add_to_cart_text'] ) ? $widget_settings['add_to_cart_text'] : '',
			'options_button_text'            => isset( $widget_settings['options_button_text'] ) ? $widget_settings['options_button_text'] : '',
			'details_button_text'            => isset( $widget_settings['details_button_text'] ) ? $widget_settings['details_button_text'] : __( 'View product', 'aomark-for-woocommerce' ),
			'excerpt_words'                 => isset( $widget_settings['excerpt_words'] ) ? $widget_settings['excerpt_words'] : 18,
			'search_placeholder'            => isset( $widget_settings['search_placeholder'] ) ? $widget_settings['search_placeholder'] : __( 'Search products', 'aomark-for-woocommerce' ),
			'search_button_text'             => isset( $widget_settings['search_button_text'] ) ? $widget_settings['search_button_text'] : __( 'Search', 'aomark-for-woocommerce' ),
			'categories_title'              => isset( $widget_settings['categories_title'] ) ? $widget_settings['categories_title'] : __( 'Categories', 'aomark-for-woocommerce' ),
			'all_categories_label'           => isset( $widget_settings['all_categories_label'] ) ? $widget_settings['all_categories_label'] : __( 'All products', 'aomark-for-woocommerce' ),
			'sorting_label'                  => isset( $widget_settings['sorting_label'] ) ? $widget_settings['sorting_label'] : __( 'Sort by', 'aomark-for-woocommerce' ),
			'filters_button_text'            => isset( $widget_settings['filters_button_text'] ) ? $widget_settings['filters_button_text'] : __( 'Filters', 'aomark-for-woocommerce' ),
			'empty_message'                  => isset( $widget_settings['empty_message'] ) ? $widget_settings['empty_message'] : __( 'No products matched your filters.', 'aomark-for-woocommerce' ),
			'mobile_breakpoint'              => isset( $widget_settings['mobile_breakpoint'] ) ? $widget_settings['mobile_breakpoint'] : 767,
		);

		return self::sanitize_settings( $settings );
	}

	/**
	 * Determine initial query state from the current standard WordPress URL.
	 *
	 * @param array $settings Sanitized settings.
	 * @return array
	 */
	public static function get_initial_state( $settings ) {
		$settings = self::sanitize_settings( $settings );
		$term_id  = $settings['base_term_id'];
		$queried  = get_queried_object();
		$term_key = self::get_state_query_key( self::TERM_QUERY_KEY, $settings );
		$page_key = self::get_state_query_key( self::PAGE_QUERY_KEY, $settings );
		$search_key = self::get_state_query_key( self::SEARCH_QUERY_KEY, $settings );
		$orderby_key = self::get_state_query_key( self::ORDERBY_QUERY_KEY, $settings );

		if (
			'' === $settings['url_scope']
			&&
			$queried instanceof WP_Term
			&& $settings['taxonomy'] === $queried->taxonomy
			&& self::is_allowed_term( absint( $queried->term_id ), $settings )
		) {
			$term_id = absint( $queried->term_id );
		}

		// Public archive filters are intentionally crawlable, read-only URL state.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if (
			'' !== $settings['url_scope']
			&& isset( $_GET[ $term_key ] )
			&& is_scalar( $_GET[ $term_key ] )
		) {
			$term_id = absint( sanitize_text_field( wp_unslash( (string) $_GET[ $term_key ] ) ) );
		}
		if ( isset( $_GET[ $search_key ] ) && is_scalar( $_GET[ $search_key ] ) ) {
			$search = self::sanitize_search(
				sanitize_text_field( wp_unslash( (string) $_GET[ $search_key ] ) )
			);
		} elseif ( '' === $settings['url_scope'] && isset( $_GET['s'] ) && is_scalar( $_GET['s'] ) ) {
			// Accept legacy/native product-search URLs, but never generate them.
			$search = self::sanitize_search( sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) );
		} else {
			$search = '';
		}
		$orderby = isset( $_GET[ $orderby_key ] ) && is_scalar( $_GET[ $orderby_key ] )
			? self::sanitize_orderby( sanitize_key( wp_unslash( (string) $_GET[ $orderby_key ] ) ) )
			: $settings['default_orderby'];
		$page = isset( $_GET[ $page_key ] ) && is_scalar( $_GET[ $page_key ] )
			? absint( sanitize_text_field( wp_unslash( (string) $_GET[ $page_key ] ) ) )
			: 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( $page < 1 && '' === $settings['url_scope'] ) {
			$page = max( 1, absint( get_query_var( 'paged', 1 ) ) );
			if ( 1 === $page ) {
				$page = max( 1, absint( get_query_var( 'page', 1 ) ) );
			}
		}

		return self::sanitize_state(
			array(
				'page'    => $page,
				'term_id' => $term_id,
				'search'  => $search,
				'orderby' => $orderby,
			),
			$settings
		);
	}

	/**
	 * Create a signed, cache-safe descriptor for the public read-only endpoint.
	 *
	 * @param array $settings Sanitized settings.
	 * @return array
	 */
	public static function create_signed_descriptor( $settings ) {
		$settings = self::sanitize_settings( $settings );
		if ( ! self::has_valid_base_scope( $settings ) ) {
			return array(
				'descriptor' => '',
				'signature'  => '',
				'settings'   => $settings,
				'valid'      => false,
				'degraded'   => false,
			);
		}

		$json     = self::encode_descriptor( $settings );
		$degraded = false;

		if ( ! self::descriptor_is_within_limit( $json ) ) {
			/*
			 * Cross-widget and benign passthrough URL state is useful, but not part
			 * of the product-query authorization boundary. Dropping it is the first
			 * deterministic degradation when a pathological URL would otherwise
			 * create an SSR descriptor that the AJAX endpoint must reject.
			 */
			$settings['document_state_query'] = array();
			$settings['passthrough_query']    = array();
			$json                             = self::encode_descriptor( $settings );
			$degraded                         = true;
		}

		if ( ! self::descriptor_is_within_limit( $json ) ) {
			/*
			 * These byte caps are stricter than the ordinary UI caps and only apply
			 * after the complete settings object still exceeded the wire contract.
			 * The effective settings are returned to the renderer, so initial HTML
			 * and subsequent AJAX responses continue to use identical policy.
			 */
			foreach ( self::descriptor_text_keys() as $key ) {
				$settings[ $key ] = self::truncate_text_bytes( $settings[ $key ], 128 );
			}
			$settings = self::sanitize_settings( $settings );
			$json     = self::encode_descriptor( $settings );
			$degraded = true;
		}

		if ( ! self::descriptor_is_within_limit( $json ) ) {
			return array(
				'descriptor' => '',
				'signature'  => '',
				'settings'   => $settings,
				'valid'      => false,
				'degraded'   => true,
			);
		}

		return array(
			'descriptor' => $json,
			'signature'  => self::sign_descriptor( $json ),
			'settings'   => $settings,
			'valid'      => true,
			'degraded'   => $degraded,
		);
	}

	/**
	 * Handle the public read-only catalog request.
	 *
	 * A nonce is intentionally not used: this route does not mutate state, and expiring
	 * nonces make full-page-cached catalogs fail. Integrity comes from the signed server
	 * descriptor; all visitor-controlled state is independently bounded and validated.
	 *
	 * @return void
	 */
	public static function handle_query() {
		if ( 'POST' !== strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Method not allowed.', 'aomark-for-woocommerce' ) ), 405 );
		}

		$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) && is_scalar( $_SERVER['CONTENT_LENGTH'] )
			? absint( $_SERVER['CONTENT_LENGTH'] )
			: 0;
		if ( $content_length > self::MAX_REQUEST_BYTES ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Request is too large.', 'aomark-for-woocommerce' ) ), 413 );
		}

		$post_validation = self::validate_post_payload();
		if ( 'too_large' === $post_validation ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Request is too large.', 'aomark-for-woocommerce' ) ), 413 );
		}
		if ( 'invalid' === $post_validation ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Request data is invalid.', 'aomark-for-woocommerce' ) ), 400 );
		}

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'WooCommerce is not available.', 'aomark-for-woocommerce' ) ), 503 );
		}

		$descriptor = self::post_scalar( 'descriptor' );
		$signature  = strtolower( self::post_scalar( 'signature' ) );

		if (
			'' === $descriptor
			|| strlen( $descriptor ) > self::MAX_DESCRIPTOR_BYTES
			|| ! preg_match( '/^[a-f0-9]{64}$/D', $signature )
			|| ! hash_equals( self::sign_descriptor( $descriptor ), $signature )
		) {
			wp_send_json_error( array( 'message' => esc_html__( 'Catalog configuration is invalid.', 'aomark-for-woocommerce' ) ), 400 );
		}

		$decoded = json_decode( $descriptor, true );
		if (
			! is_array( $decoded )
			|| JSON_ERROR_NONE !== json_last_error()
			|| 1 !== ( isset( $decoded['schema'] ) ? absint( $decoded['schema'] ) : 0 )
			|| ! isset( $decoded['settings'] )
			|| ! is_array( $decoded['settings'] )
			|| count( $decoded ) !== 2
		) {
			wp_send_json_error( array( 'message' => esc_html__( 'Catalog configuration could not be read.', 'aomark-for-woocommerce' ) ), 400 );
		}

		$settings = self::sanitize_settings( $decoded['settings'] );
		if ( ! self::has_valid_base_scope( $settings ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Catalog scope is no longer available.', 'aomark-for-woocommerce' ) ), 400 );
		}
		$state    = self::sanitize_state(
			array(
				'page'    => self::post_scalar( 'page' ),
				'term_id' => self::post_scalar( 'term_id' ),
				'search'  => self::post_scalar( 'search' ),
				'orderby' => self::post_scalar( 'orderby' ),
			),
			$settings
		);

		$query       = self::run_query( $settings, $state );
		$max_pages   = min( self::MAX_PAGE, max( 1, (int) $query->max_num_pages ) );
		if ( $state['page'] > $max_pages ) {
			$state['page'] = $max_pages;
			$query         = self::run_query( $settings, $state );
		}
		$state_url   = self::build_state_url( $settings, $state );
		$description = self::get_archive_description_html( $settings, $state['term_id'] );
		$base_state  = $state;
		$base_state['page']    = 1;
		$base_state['search']  = '';
		$base_state['orderby'] = $settings['default_orderby'];

		wp_send_json_success(
			array(
				'productsHtml'    => self::get_products_html( $query, $settings ),
				'resultCountHtml' => self::get_result_count_html( $query, $settings, $state['page'] ),
				'paginationHtml'  => self::get_pagination_html( $query, $settings, $state ),
				'categoriesHtml'  => self::get_categories_html( $settings, $state ),
				'descriptionHtml' => $description,
				'archiveTitle'   => self::get_archive_title( $settings, $state ),
				'state'           => $state,
				'stateUrl'        => $state_url,
				'baseUrl'         => self::build_state_url( $settings, $base_state ),
				'documentTitle'   => self::get_document_title( $settings, $state ),
				'foundPosts'      => (int) $query->found_posts,
				'maxPages'        => $max_pages,
			)
		);
	}

	/**
	 * Run the product query with a tightly scoped search extension.
	 *
	 * @param array $settings Sanitized settings.
	 * @param array $state Sanitized state.
	 * @return WP_Query
	 */
	public static function run_query( $settings, $state ) {
		$settings = self::sanitize_settings( $settings );
		$state    = self::sanitize_state( $state, $settings );
		$args     = self::build_query_args( $settings, $state );

		if ( '' !== $state['search'] ) {
			self::$active_search = $state['search'];
			add_filter( 'posts_clauses', array( __CLASS__, 'filter_search_clauses' ), 20, 2 );
		}

		try {
			$query = new WP_Query( $args );
		} finally {
			if ( '' !== $state['search'] ) {
				remove_filter( 'posts_clauses', array( __CLASS__, 'filter_search_clauses' ), 20 );
				self::$active_search = '';
			}
			if ( function_exists( 'WC' ) && WC()->query && method_exists( WC()->query, 'remove_ordering_args' ) ) {
				WC()->query->remove_ordering_args();
			}
		}

		if ( $settings['show_image'] && function_exists( 'update_post_thumbnail_cache' ) ) {
			update_post_thumbnail_cache( $query );
		}

		return $query;
	}

	/**
	 * Build WooCommerce-aware WP_Query arguments.
	 *
	 * @param array $settings Sanitized settings.
	 * @param array $state Sanitized state.
	 * @return array
	 */
	public static function build_query_args( $settings, $state ) {
		$settings  = self::sanitize_settings( $settings );
		$state     = self::sanitize_state( $state, $settings );
		$base_scope_is_valid = self::has_valid_base_scope( $settings );
		$tax_query = array( 'relation' => 'AND' );
		$visibility_ids = function_exists( 'wc_get_product_visibility_term_ids' )
			? wc_get_product_visibility_term_ids()
			: array();
		$excluded_visibility = array();

		if ( ! empty( $visibility_ids['exclude-from-catalog'] ) ) {
			$excluded_visibility[] = absint( $visibility_ids['exclude-from-catalog'] );
		}
		$hide_out_of_stock = 'yes' === $settings['hide_out_of_stock']
			|| ( 'inherit' === $settings['hide_out_of_stock'] && 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) );
		if ( $hide_out_of_stock && ! empty( $visibility_ids['outofstock'] ) ) {
			$excluded_visibility[] = absint( $visibility_ids['outofstock'] );
		}

		$excluded_visibility = array_values( array_unique( array_filter( $excluded_visibility ) ) );
		if ( ! empty( $excluded_visibility ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $excluded_visibility,
				'operator' => 'NOT IN',
			);
		}

		if ( $state['term_id'] > 0 ) {
			$tax_query[] = array(
				'taxonomy'         => $settings['taxonomy'],
				'field'            => 'term_id',
				'terms'            => array( $state['term_id'] ),
				'include_children' => is_taxonomy_hierarchical( $settings['taxonomy'] ),
			);
		}

		if ( function_exists( 'WC' ) && WC()->query ) {
			$filtered_tax_query = apply_filters(
				'woocommerce_product_query_tax_query', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Preserve WooCommerce catalog-visibility integrations.
				$tax_query,
				WC()->query
			);
			if ( is_array( $filtered_tax_query ) ) {
				$tax_query = array_filter( $filtered_tax_query );
			}
		}

		$meta_query = array();
		if ( function_exists( 'WC' ) && WC()->query && method_exists( WC()->query, 'get_meta_query' ) ) {
			$meta_query = WC()->query->get_meta_query( array(), false );
		}

		$args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => $settings['products_per_page'],
			'paged'                  => $state['page'],
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => false,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
			'tax_query'              => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required WooCommerce catalog visibility and taxonomy scope.
			'meta_query'             => is_array( $meta_query ) ? $meta_query : array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Reuses WooCommerce's native catalog policy.
			'aomark_wc_search'       => $state['search'],
			'aomark_wc_search_tax'   => $settings['taxonomy'],
		);
		if ( ! $base_scope_is_valid ) {
			/*
			 * A deleted or moved signed base term must never silently become the
			 * all-products scope, even if another integration rewrites tax_query.
			 */
			$args['post__in'] = array( 0 );
		}

		$ordering_args = array();
		if ( function_exists( 'WC' ) && WC()->query && method_exists( WC()->query, 'get_catalog_ordering_args' ) ) {
			$ordering_key = $state['orderby'];
			$order        = 'ASC';
			if ( 'price-desc' === $ordering_key ) {
				$ordering_key = 'price';
				$order        = 'DESC';
			} elseif ( 'title-desc' === $ordering_key ) {
				$ordering_key = 'title';
				$order        = 'DESC';
			} elseif ( in_array( $ordering_key, array( 'date', 'popularity', 'rating' ), true ) ) {
				$order = 'DESC';
			}
			$ordering_args = WC()->query->get_catalog_ordering_args( $ordering_key, $order );
		}

		if ( is_array( $ordering_args ) ) {
			foreach ( array( 'orderby', 'order', 'meta_key' ) as $ordering_key ) {
				if ( isset( $ordering_args[ $ordering_key ] ) ) {
					$args[ $ordering_key ] = $ordering_args[ $ordering_key ];
				}
			}
		}

		if ( 'title' === $state['orderby'] || 'title-desc' === $state['orderby'] ) {
			$args['orderby'] = 'title';
			$args['order']   = 'title-desc' === $state['orderby'] ? 'DESC' : 'ASC';
		}

		if ( empty( $args['orderby'] ) ) {
			$args['orderby'] = array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			);
		}

		/**
		 * Filter catalog query arguments after all public state has been validated.
		 *
		 * @param array $args Query arguments.
		 * @param array $settings Signed widget settings.
		 * @param array $state Validated visitor state.
		 */
		return apply_filters( 'aomark_for_woocommerce_catalog_query_args', $args, $settings, $state );
	}

	/**
	 * Extend this catalog query's search to SKU and attached term names.
	 *
	 * @param array    $clauses Query SQL clauses.
	 * @param WP_Query $query Query.
	 * @return array
	 */
	public static function filter_search_clauses( $clauses, $query ) {
		$search = $query->get( 'aomark_wc_search' );
		if ( '' === self::$active_search || self::$active_search !== $search ) {
			return $clauses;
		}

		global $wpdb;

		$like     = '%' . $wpdb->esc_like( self::$active_search ) . '%';
		$taxonomy = self::sanitize_product_taxonomy( $query->get( 'aomark_wc_search_tax' ) );
		$clauses['where'] .= $wpdb->prepare(
			" AND ({$wpdb->posts}.post_title LIKE %s"
			. " OR {$wpdb->posts}.post_excerpt LIKE %s"
			. " OR {$wpdb->posts}.post_content LIKE %s"
			. " OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} AS aomark_wc_search_sku"
			. " WHERE aomark_wc_search_sku.post_id = {$wpdb->posts}.ID"
			. " AND aomark_wc_search_sku.meta_key = '_sku'"
			. ' AND aomark_wc_search_sku.meta_value LIKE %s)'
			. " OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} AS aomark_wc_search_rel"
			. " INNER JOIN {$wpdb->term_taxonomy} AS aomark_wc_search_tax"
			. ' ON aomark_wc_search_tax.term_taxonomy_id = aomark_wc_search_rel.term_taxonomy_id'
			. " INNER JOIN {$wpdb->terms} AS aomark_wc_search_term"
			. ' ON aomark_wc_search_term.term_id = aomark_wc_search_tax.term_id'
			. " WHERE aomark_wc_search_rel.object_id = {$wpdb->posts}.ID"
			. ' AND aomark_wc_search_tax.taxonomy = %s'
			. ' AND aomark_wc_search_term.name LIKE %s))',
			$like,
			$like,
			$like,
			$like,
			$taxonomy,
			$like
		);

		return $clauses;
	}

	/**
	 * Render product result cards.
	 *
	 * @param WP_Query $query Product query.
	 * @param array    $settings Sanitized settings.
	 * @return string
	 */
	public static function get_products_html( $query, $settings ) {
		$settings = self::sanitize_settings( $settings );
		ob_start();

		if ( $query->have_posts() ) {
			echo '<div class="aomark-wc-catalog__grid">';
			while ( $query->have_posts() ) {
				$query->the_post();
				self::render_product_card( get_the_ID(), $settings );
			}
			echo '</div>';
		} else {
			echo '<p class="aomark-wc-catalog__empty">' . esc_html( $settings['empty_message'] ) . '</p>';
		}

		wp_reset_postdata();
		return (string) ob_get_clean();
	}

	/**
	 * Render one theme-neutral product card.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $settings Sanitized settings.
	 * @return void
	 */
	public static function render_product_card( $product_id, $settings ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		$previous_product    = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce templates require this core global.
		try {
		$permalink           = get_permalink( $product_id );
		$terms               = get_the_terms( $product_id, $settings['taxonomy'] );
		$term                = null;
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $candidate_term ) {
				if (
					$candidate_term instanceof WP_Term
					&& self::is_allowed_term( $candidate_term->term_id, $settings )
				) {
					$term = $candidate_term;
					break;
				}
			}
		}
		$excerpt             = $product->get_short_description();
		if ( '' === trim( wp_strip_all_tags( $excerpt ) ) ) {
			$excerpt = get_the_excerpt( $product_id );
		}

		echo '<article class="aomark-wc-product-card" data-product-id="' . esc_attr( $product_id ) . '">';

		if ( $settings['show_image'] ) {
			echo '<div class="aomark-wc-product-card__media">';
			echo '<a href="' . esc_url( $permalink ) . '"';
			self::render_product_link_attributes( $settings );
			if ( $settings['show_title'] ) {
				echo ' tabindex="-1" aria-hidden="true"';
			} else {
				echo ' aria-label="' . esc_attr(
					sprintf(
						/* translators: %s: product name. */
						__( 'View %s', 'aomark-for-woocommerce' ),
						$product->get_name()
					)
				) . '"';
			}
			echo '>';
			echo wp_kses_post(
				$product->get_image(
					'woocommerce_thumbnail',
					array(
						'class'   => 'aomark-wc-product-card__image',
					)
				)
			);
			echo '</a>';

			if ( $settings['show_sale_badge'] && $product->is_on_sale() ) {
				echo '<span class="aomark-wc-product-card__badge">' . esc_html__( 'Sale', 'aomark-for-woocommerce' ) . '</span>';
			}
			echo '</div>';
		}

		echo '<div class="aomark-wc-product-card__body">';

		if ( $settings['show_taxonomy'] && $term instanceof WP_Term ) {
			$term_link = self::get_term_or_catalog_url( $settings, $term->term_id );
			echo '<div class="aomark-wc-product-card__taxonomy">';
			echo '<a href="' . esc_url( $term_link ) . '">' . esc_html( $term->name ) . '</a>';
			echo '</div>';
		}

		if ( $settings['show_title'] ) {
			echo '<h3 class="aomark-wc-product-card__title"><a href="' . esc_url( $permalink ) . '"';
			self::render_product_link_attributes( $settings );
			echo '>'
				. esc_html( $product->get_name() )
				. '</a></h3>';
		}

		if ( $settings['show_excerpt'] && '' !== trim( wp_strip_all_tags( $excerpt ) ) ) {
			echo '<div class="aomark-wc-product-card__excerpt">'
				. esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $excerpt ) ), $settings['excerpt_words'], '…' ) )
				. '</div>';
		}

		if ( $settings['show_stock_status'] ) {
			$availability = $product->get_availability();
			if ( ! empty( $availability['availability'] ) ) {
				echo '<p class="aomark-wc-product-card__stock ' . esc_attr( $availability['class'] ) . '">'
					. esc_html( $availability['availability'] )
					. '</p>';
			}
		}

		echo '<div class="aomark-wc-product-card__footer">';

		if ( $settings['show_price'] ) {
			$price_html = $product->get_price_html();
			echo '<div class="aomark-wc-product-card__price">'
				. ( $price_html ? wp_kses_post( $price_html ) : '<span aria-hidden="true">&nbsp;</span>' )
				. '</div>';
		}

		if ( $settings['show_add_to_cart'] || $settings['show_details_button'] ) {
			echo '<div class="aomark-wc-product-card__actions">';
			if ( $settings['show_add_to_cart'] ) {
				self::render_loop_add_to_cart( $product, $settings );
			}
			if ( $settings['show_details_button'] && '' !== $settings['details_button_text'] ) {
				$details_label = sprintf(
					/* translators: 1: action label, 2: product name. */
					__( '%1$s: %2$s', 'aomark-for-woocommerce' ),
					$settings['details_button_text'],
					$product->get_name()
				);
				echo '<a class="aomark-wc-product-card__details" href="' . esc_url( $permalink ) . '"';
				self::render_product_link_attributes( $settings );
				echo ' aria-label="'
					. esc_attr( $details_label ) . '">'
					. esc_html( $settings['details_button_text'] )
					. '</a>';
			}
			echo '</div>';
		}

		echo '</div></div></article>';

		} finally {
			if ( null === $previous_product ) {
				unset( $GLOBALS['product'] );
			} else {
				$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restore the WooCommerce core global.
			}
		}
	}

	/**
	 * Render a native WooCommerce-compatible loop action for every product type.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $settings Sanitized settings.
	 * @return void
	 */
	private static function render_loop_add_to_cart( $product, $settings ) {
		self::$loop_action_settings = $settings;
		add_filter( 'woocommerce_loop_add_to_cart_args', array( __CLASS__, 'filter_loop_action_args' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'filter_loop_action_text' ), 20, 2 );

		try {
			woocommerce_template_loop_add_to_cart();
		} finally {
			remove_filter( 'woocommerce_loop_add_to_cart_args', array( __CLASS__, 'filter_loop_action_args' ), 20 );
			remove_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'filter_loop_action_text' ), 20 );
			self::$loop_action_settings = array();
		}
	}

	/**
	 * Add the scoped class while retaining WooCommerce's native loop attributes.
	 *
	 * @param array      $args Native arguments.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function filter_loop_action_args( $args, $product ) {
		if ( ! is_array( $args ) ) {
			$args = array();
		}
		$classes       = isset( $args['class'] ) && is_scalar( $args['class'] ) ? (string) $args['class'] : '';
		$args['class'] = trim( $classes . ' aomark-wc-product-card__cart' );

		$is_direct_add = $product instanceof WC_Product
			&& $product->supports( 'ajax_add_to_cart' )
			&& $product->is_purchasable()
			&& $product->is_in_stock();
		if (
			! $is_direct_add
			&& ! empty( self::$loop_action_settings )
			&& 'new_window' === self::$loop_action_settings['product_link_target']
		) {
			$attributes = isset( $args['attributes'] ) && is_array( $args['attributes'] )
				? $args['attributes']
				: array();
			$rel        = isset( $attributes['rel'] ) && is_scalar( $attributes['rel'] )
				? preg_split( '/\s+/', trim( (string) $attributes['rel'] ) )
				: array();
			$rel        = is_array( $rel ) ? $rel : array();
			$rel[]      = 'noopener';

			$attributes['target'] = '_blank';
			$attributes['rel']    = implode( ' ', array_unique( array_filter( $rel ) ) );
			$args['attributes']   = $attributes;
		}

		return $args;
	}

	/**
	 * Render safe attributes for plugin-owned product-page links.
	 *
	 * @param array $settings Sanitized settings.
	 * @return void
	 */
	private static function render_product_link_attributes( $settings ) {
		if ( 'new_window' === $settings['product_link_target'] ) {
			echo ' target="_blank" rel="noopener"';
		}
	}

	/**
	 * Apply optional per-widget text without replacing the native product-type action.
	 *
	 * @param string     $text Native text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function filter_loop_action_text( $text, $product ) {
		if ( ! $product instanceof WC_Product || empty( self::$loop_action_settings ) ) {
			return $text;
		}
		if ( $product->is_type( 'simple' ) && '' !== self::$loop_action_settings['add_to_cart_text'] ) {
			return self::$loop_action_settings['add_to_cart_text'];
		}
		if (
			in_array( $product->get_type(), array( 'variable', 'grouped' ), true )
			&& '' !== self::$loop_action_settings['options_button_text']
		) {
			return self::$loop_action_settings['options_button_text'];
		}
		return $text;
	}

	/**
	 * Render result count.
	 *
	 * @param WP_Query $query Query.
	 * @param array    $settings Settings.
	 * @param int      $page Page.
	 * @return string
	 */
	public static function get_result_count_html( $query, $settings, $page ) {
		if ( ! $settings['show_result_count'] ) {
			return '';
		}

		$total = (int) $query->found_posts;
		if ( $total < 1 ) {
			return '<span>' . esc_html__( 'No products found.', 'aomark-for-woocommerce' ) . '</span>';
		}

		$first = ( ( max( 1, absint( $page ) ) - 1 ) * $settings['products_per_page'] ) + 1;
		$last  = min( $total, max( 1, absint( $page ) ) * $settings['products_per_page'] );

		return '<span>'
			. esc_html(
				sprintf(
					/* translators: 1: first result, 2: last result, 3: total results. */
					__( 'Showing %1$d–%2$d of %3$d products', 'aomark-for-woocommerce' ),
					$first,
					$last,
					$total
				)
			)
			. '</span>';
	}

	/**
	 * Render crawlable pagination links.
	 *
	 * @param WP_Query $query Query.
	 * @param array    $settings Settings.
	 * @param array    $state State.
	 * @return string
	 */
	public static function get_pagination_html( $query, $settings, $state ) {
		$max_pages = min( self::MAX_PAGE, max( 1, (int) $query->max_num_pages ) );
		if ( ! $settings['show_pagination'] || $max_pages < 2 ) {
			return '';
		}

		$current = min( $max_pages, max( 1, absint( $state['page'] ) ) );
		$pages   = self::pagination_window(
			$current,
			$max_pages,
			$settings['pagination_mid_size'],
			$settings['pagination_end_size']
		);
		ob_start();

		echo '<nav class="aomark-wc-catalog__pagination" aria-label="' . esc_attr__( 'Product pages', 'aomark-for-woocommerce' ) . '">';

		if ( $current > 1 ) {
			$previous_state         = $state;
			$previous_state['page'] = $current - 1;
			echo '<a class="aomark-wc-catalog__page aomark-wc-catalog__page--previous" data-page="' . esc_attr( $current - 1 ) . '" href="'
				. esc_url( self::build_state_url( $settings, $previous_state ) ) . '">'
				. esc_html( $settings['pagination_previous_text'] ) . '</a>';
		}

		$last_was_gap = false;
		foreach ( $pages as $page ) {
			if ( 'gap' === $page ) {
				if ( ! $last_was_gap ) {
					echo '<span class="aomark-wc-catalog__page-gap" aria-hidden="true">…</span>';
				}
				$last_was_gap = true;
				continue;
			}

			$last_was_gap      = false;
			$page_state        = $state;
			$page_state['page'] = absint( $page );
			$is_current        = absint( $page ) === $current;
			echo '<a class="aomark-wc-catalog__page' . ( $is_current ? ' is-current' : '' ) . '" data-page="' . esc_attr( $page ) . '" href="'
				. esc_url( self::build_state_url( $settings, $page_state ) ) . '"'
				. ( $is_current ? ' aria-current="page"' : '' ) . '>'
				. esc_html( $page ) . '</a>';
		}

		if ( $current < $max_pages ) {
			$next_state         = $state;
			$next_state['page'] = $current + 1;
			echo '<a class="aomark-wc-catalog__page aomark-wc-catalog__page--next" data-page="' . esc_attr( $current + 1 ) . '" href="'
				. esc_url( self::build_state_url( $settings, $next_state ) ) . '">'
				. esc_html( $settings['pagination_next_text'] ) . '</a>';
		}

		echo '</nav>';
		return (string) ob_get_clean();
	}

	/**
	 * Render a valid GET product search form.
	 *
	 * @param array  $settings Settings.
	 * @param array  $state State.
	 * @param string $instance_id Widget instance.
	 * @return string
	 */
	public static function get_search_html( $settings, $state, $instance_id ) {
		if ( ! $settings['show_search'] ) {
			return '';
		}

		$input_id = 'aomark-wc-search-' . sanitize_html_class( $instance_id );
		$action   = self::get_term_or_catalog_url( $settings, $state['term_id'] );
		$search_key = self::get_state_query_key( self::SEARCH_QUERY_KEY, $settings );
		$orderby_key = self::get_state_query_key( self::ORDERBY_QUERY_KEY, $settings );
		ob_start();
		?>
		<form class="aomark-wc-catalog__search" role="search" method="get" action="<?php echo esc_url( $action ); ?>">
			<label class="screen-reader-text" for="<?php echo esc_attr( $input_id ); ?>"><?php esc_html_e( 'Search products', 'aomark-for-woocommerce' ); ?></label>
			<input
				id="<?php echo esc_attr( $input_id ); ?>"
				class="aomark-wc-catalog__search-input"
				type="search"
				name="<?php echo esc_attr( $search_key ); ?>"
				maxlength="<?php echo esc_attr( self::MAX_SEARCH_LENGTH ); ?>"
				value="<?php echo esc_attr( $state['search'] ); ?>"
				placeholder="<?php echo esc_attr( $settings['search_placeholder'] ); ?>"
				autocomplete="off"
			/>
			<?php echo self::get_action_query_hidden_inputs( $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $state['orderby'] !== $settings['default_orderby'] ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $orderby_key ); ?>" value="<?php echo esc_attr( $state['orderby'] ); ?>" />
			<?php endif; ?>
			<?php if ( $settings['show_search_button'] ) : ?>
				<button class="aomark-wc-catalog__search-button" type="submit"><?php echo esc_html( $settings['search_button_text'] ); ?></button>
			<?php endif; ?>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render hierarchical or flat taxonomy filter links.
	 *
	 * @param array $settings Settings.
	 * @param array $state Catalog state.
	 * @return string
	 */
	public static function get_categories_html( $settings, $state ) {
		if (
			! $settings['show_categories']
			|| ! taxonomy_exists( $settings['taxonomy'] )
			|| ! self::has_valid_base_scope( $settings )
		) {
			return '';
		}

		$state       = self::sanitize_state( $state, $settings );
		$active_term = $state['term_id'];
		$hierarchical = is_taxonomy_hierarchical( $settings['taxonomy'] );
		$query_args   = array(
			'taxonomy'   => $settings['taxonomy'],
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => $settings['category_limit'],
			'pad_counts' => true,
		);

		if ( $hierarchical && $settings['base_term_id'] > 0 ) {
			$query_args['child_of'] = $settings['base_term_id'];
		}

		$terms = get_terms( $query_args );
		if ( is_wp_error( $terms ) ) {
			return '';
		}
		if ( ! $hierarchical && $settings['base_term_id'] > 0 ) {
			$terms = array();
		}
		$term_counts = self::get_catalog_term_counts( $terms, $settings );
		if ( ! empty( $term_counts ) ) {
			$terms = array_values(
				array_filter(
					$terms,
					function ( $term ) use ( $term_counts ) {
						return ! isset( $term_counts[ $term->term_id ] ) || $term_counts[ $term->term_id ] > 0;
					}
				)
			);
		}

		$root_term           = $settings['base_term_id'];
		$root_state          = $state;
		$root_state['page']  = 1;
		$root_state['term_id'] = $root_term;
		$root_url            = self::build_state_url( $settings, $root_state );
		$children  = array();

		foreach ( $terms as $term ) {
			$parent = $hierarchical ? absint( $term->parent ) : $root_term;
			if ( ! isset( $children[ $parent ] ) ) {
				$children[ $parent ] = array();
			}
			$children[ $parent ][] = $term;
		}

		$ancestor_ids = $active_term > 0
			? array_map( 'absint', get_ancestors( $active_term, $settings['taxonomy'], 'taxonomy' ) )
			: array();
		ob_start();
		?>
		<div class="aomark-wc-catalog__categories">
			<h3 class="aomark-wc-catalog__filter-title"><?php echo esc_html( $settings['categories_title'] ); ?></h3>
			<ul class="aomark-wc-catalog__category-list">
				<li class="aomark-wc-catalog__category-item">
					<a
						class="aomark-wc-catalog__category-link<?php echo $active_term === $root_term ? ' is-current' : ''; ?>"
						data-term-id="<?php echo esc_attr( $root_term ); ?>"
						href="<?php echo esc_url( $root_url ); ?>"
						<?php echo $active_term === $root_term ? 'aria-current="page"' : ''; ?>
					>
						<span><?php echo esc_html( $settings['all_categories_label'] ); ?></span>
					</a>
				</li>
				<?php
				$first_parent = $hierarchical ? $root_term : $root_term;
				self::render_term_branch( $children, $first_parent, $active_term, $ancestor_ids, $settings, $term_counts, $state, 1 );
				?>
			</ul>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render sorting as a standard GET form.
	 *
	 * @param array $settings Settings.
	 * @param array $state State.
	 * @return string
	 */
	public static function get_sorting_html( $settings, $state ) {
		if ( ! $settings['show_sorting'] ) {
			return '';
		}

		$options = self::sorting_options();
		$action  = self::get_term_or_catalog_url( $settings, $state['term_id'] );
		$search_key = self::get_state_query_key( self::SEARCH_QUERY_KEY, $settings );
		$orderby_key = self::get_state_query_key( self::ORDERBY_QUERY_KEY, $settings );
		ob_start();
		?>
		<form class="aomark-wc-catalog__sorting" method="get" action="<?php echo esc_url( $action ); ?>">
			<?php echo self::get_action_query_hidden_inputs( $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php $select_id = 'aomark-wc-orderby-' . wp_unique_id(); ?>
			<label for="<?php echo esc_attr( $select_id ); ?>">
				<span class="aomark-wc-catalog__sorting-label"><?php echo esc_html( $settings['sorting_label'] ); ?></span>
				<select id="<?php echo esc_attr( $select_id ); ?>" class="aomark-wc-catalog__sorting-select" name="<?php echo esc_attr( $orderby_key ); ?>">
					<?php foreach ( $options as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $state['orderby'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php if ( '' !== $state['search'] ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $search_key ); ?>" value="<?php echo esc_attr( $state['search'] ); ?>" />
			<?php endif; ?>
			<button class="aomark-wc-catalog__sort-submit" type="submit"><?php esc_html_e( 'Apply', 'aomark-for-woocommerce' ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Return the archive description for the selected taxonomy term or shop.
	 *
	 * @param array $settings Settings.
	 * @param int   $term_id Term ID.
	 * @return string
	 */
	public static function get_archive_description_html( $settings, $term_id ) {
		if ( ! $settings['show_archive_description'] ) {
			return '';
		}

		$description = '';
		$term_id     = absint( $term_id );

		if ( $term_id > 0 && self::term_belongs_to_taxonomy( $term_id, $settings['taxonomy'] ) ) {
			$description = term_description( $term_id );
		} elseif ( $settings['base_term_id'] > 0 ) {
			$description = term_description( $settings['base_term_id'] );
		} elseif ( function_exists( 'wc_get_page_id' ) ) {
			$shop_id = wc_get_page_id( 'shop' );
			if ( $shop_id > 0 ) {
				$description = (string) get_post_field( 'post_content', $shop_id );
				if ( function_exists( 'wc_format_content' ) ) {
					$description = wc_format_content( wp_kses_post( $description ) );
				}
			}
		}

		$description = trim( $description );
		if ( '' === $description ) {
			return '';
		}

		return '<div class="aomark-wc-catalog__description-content">' . wp_kses_post( $description ) . '</div>';
	}

	/**
	 * Build a canonical, crawlable URL for a catalog state.
	 *
	 * @param array $settings Settings.
	 * @param array $state State.
	 * @return string
	 */
	public static function build_state_url( $settings, $state ) {
		$settings = self::sanitize_settings( $settings );
		$state    = self::sanitize_state( $state, $settings );
		$base_url = self::get_term_or_catalog_url( $settings, $state['term_id'] );
		$parts    = wp_parse_url( $base_url );
		$query    = array();
		$page_key = self::get_state_query_key( self::PAGE_QUERY_KEY, $settings );
		$search_key = self::get_state_query_key( self::SEARCH_QUERY_KEY, $settings );
		$orderby_key = self::get_state_query_key( self::ORDERBY_QUERY_KEY, $settings );

		if ( isset( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
		}

		unset( $query[ $page_key ], $query[ $search_key ], $query[ $orderby_key ] );
		if ( '' === $settings['url_scope'] ) {
			unset(
				$query[ self::PAGE_QUERY_KEY ],
				$query[ self::SEARCH_QUERY_KEY ],
				$query['paged'],
				$query['page'],
				$query['s'],
				$query['post_type'],
				$query['orderby']
			);
		}
		$base_without_query = preg_replace( '/[?#].*$/', '', $base_url );
		$url                = $base_without_query;

		if ( $state['page'] > 1 ) {
			$query[ $page_key ] = $state['page'];
		}

		if ( '' !== $state['search'] ) {
			$query[ $search_key ] = $state['search'];
		}

		if ( $state['orderby'] !== $settings['default_orderby'] ) {
			$query[ $orderby_key ] = $state['orderby'];
		}

		return empty( $query ) ? $url : add_query_arg( $query, $url );
	}

	/**
	 * Keep core document titles aligned with reload-safe owner search URLs.
	 *
	 * SEO integrations that provide a complete pre_get_document_title value remain
	 * authoritative because WordPress bypasses this parts filter in that case.
	 *
	 * @param array $parts Core document-title parts.
	 * @return array
	 */
	public static function filter_document_title_parts( $parts ) {
		if (
			! is_array( $parts )
			|| is_admin()
			|| ! is_array( self::$document_title_owner_settings )
			|| ! self::represents_current_archive( self::$document_title_owner_settings )
			|| ! ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) )
		) {
			return $parts;
		}

		// Public, read-only archive state does not require a nonce.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET[ self::SEARCH_QUERY_KEY ] ) && is_scalar( $_GET[ self::SEARCH_QUERY_KEY ] )
			? self::sanitize_search( sanitize_text_field( wp_unslash( (string) $_GET[ self::SEARCH_QUERY_KEY ] ) ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '' !== $search ) {
			$parts['title'] = sprintf(
				/* translators: %s: product search phrase. */
				__( 'Search results for “%s”', 'aomark-for-woocommerce' ),
				$search
			);
		}

		return $parts;
	}

	/**
	 * Register the one catalog that actually rendered as this archive's URL owner.
	 *
	 * This is intentionally render-time evidence. The method never scans saved
	 * Elementor data or assumes that a query parameter proves a widget is active.
	 *
	 * @param array $settings Resolved owner settings.
	 * @return bool
	 */
	public static function register_document_title_owner( $settings ) {
		if ( is_array( self::$document_title_owner_settings ) ) {
			return false;
		}

		$settings = self::sanitize_settings( $settings );
		if ( '' !== $settings['url_scope'] || ! self::represents_current_archive( $settings ) ) {
			return false;
		}

		self::$document_title_owner_settings = $settings;
		return true;
	}

	/**
	 * Get a useful document title for history state changes.
	 *
	 * @param array $settings Settings.
	 * @param array $state State.
	 * @return string
	 */
	public static function get_document_title( $settings, $state ) {
		$title = '';

		if ( $state['term_id'] > 0 ) {
			$term = get_term( $state['term_id'], $settings['taxonomy'] );
			if ( $term instanceof WP_Term ) {
				$title = $term->name;
			}
		}

		if ( '' === $title && function_exists( 'wc_get_page_id' ) ) {
			$shop_id = wc_get_page_id( 'shop' );
			$title   = $shop_id > 0 ? get_the_title( $shop_id ) : '';
		}

		if ( '' !== $state['search'] ) {
			$title = sprintf(
				/* translators: %s: product search phrase. */
				__( 'Search results for “%s”', 'aomark-for-woocommerce' ),
				$state['search']
			);
		}

		$site_name = get_bloginfo( 'name' );
		return wp_strip_all_tags( $title . ( $site_name ? ' – ' . $site_name : '' ) );
	}

	/**
	 * Get the visible archive title for initial and AJAX rendering.
	 *
	 * @param array $settings Settings.
	 * @param array $state State.
	 * @return string
	 */
	public static function get_archive_title( $settings, $state ) {
		if ( '' !== $state['search'] ) {
			return sprintf(
				/* translators: %s: product search phrase. */
				__( 'Search results for “%s”', 'aomark-for-woocommerce' ),
				$state['search']
			);
		}
		if ( $state['term_id'] > 0 ) {
			$term = get_term( $state['term_id'], $settings['taxonomy'] );
			if ( $term instanceof WP_Term ) {
				return $term->name;
			}
		}
		if ( function_exists( 'wc_get_page_id' ) ) {
			$shop_id = wc_get_page_id( 'shop' );
			if ( $shop_id > 0 ) {
				return get_the_title( $shop_id );
			}
		}
		return __( 'Products', 'aomark-for-woocommerce' );
	}

	/**
	 * Validate visitor state against the signed descriptor.
	 *
	 * @param array $state Raw state.
	 * @param array $settings Settings.
	 * @return array
	 */
	private static function sanitize_state( $state, $settings ) {
		$state = is_array( $state ) ? $state : array();
		$page  = isset( $state['page'] ) && is_scalar( $state['page'] ) ? absint( $state['page'] ) : 1;
		$term  = isset( $state['term_id'] ) && is_scalar( $state['term_id'] ) ? absint( $state['term_id'] ) : $settings['base_term_id'];

		if ( ! self::is_allowed_term( $term, $settings ) ) {
			$term = $settings['base_term_id'];
		}

		$search = isset( $state['search'] ) && is_scalar( $state['search'] )
			? self::sanitize_search( (string) $state['search'] )
			: '';
		$orderby = isset( $state['orderby'] ) && is_scalar( $state['orderby'] )
			? self::sanitize_orderby( (string) $state['orderby'] )
			: $settings['default_orderby'];

		return array(
			'page'    => max( 1, min( self::MAX_PAGE, $page ) ),
			'term_id' => $term,
			'search'  => $search,
			'orderby' => $orderby,
		);
	}

	/**
	 * Validate a product taxonomy name.
	 *
	 * @param mixed $taxonomy Taxonomy.
	 * @return string
	 */
	private static function sanitize_product_taxonomy( $taxonomy ) {
		$taxonomy = is_scalar( $taxonomy ) ? sanitize_key( (string) $taxonomy ) : '';
		return self::is_product_taxonomy( $taxonomy ) ? $taxonomy : 'product_cat';
	}

	/**
	 * Whether a taxonomy is public product classification supported by WooCommerce.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	private static function is_product_taxonomy( $taxonomy ) {
		if ( in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) ) {
			return taxonomy_exists( $taxonomy );
		}

		return 0 === strpos( $taxonomy, 'pa_' )
			&& taxonomy_exists( $taxonomy )
			&& is_object_in_taxonomy( 'product', $taxonomy );
	}

	/**
	 * Whether these resolved settings can faithfully represent this archive URL.
	 *
	 * @param array $settings Sanitized settings.
	 * @return bool
	 */
	public static function represents_current_archive( $settings ) {
		$settings = self::sanitize_settings( $settings );

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return 0 === $settings['base_term_id']
				&& untrailingslashit( $settings['catalog_url'] ) === untrailingslashit( self::get_shop_url() );
		}

		if ( ! function_exists( 'is_product_taxonomy' ) || ! is_product_taxonomy() ) {
			return false;
		}

		$queried = get_queried_object();
		return $queried instanceof WP_Term
			&& $settings['taxonomy'] === $queried->taxonomy
			&& self::is_allowed_term( absint( $queried->term_id ), $settings );
	}

	/**
	 * Whether a selected term is valid and stays inside the signed base branch.
	 *
	 * @param int   $term_id Term ID.
	 * @param array $settings Settings.
	 * @return bool
	 */
	private static function is_allowed_term( $term_id, $settings ) {
		$term_id = absint( $term_id );
		if ( 0 === $term_id ) {
			return 0 === $settings['base_term_id'];
		}

		if ( ! self::term_belongs_to_taxonomy( $term_id, $settings['taxonomy'] ) ) {
			return false;
		}

		if ( 0 === $settings['base_term_id'] || $term_id === $settings['base_term_id'] ) {
			return true;
		}

		if ( ! is_taxonomy_hierarchical( $settings['taxonomy'] ) ) {
			return false;
		}

		$ancestors = array_map( 'absint', get_ancestors( $term_id, $settings['taxonomy'], 'taxonomy' ) );
		return in_array( $settings['base_term_id'], $ancestors, true );
	}

	/**
	 * Whether the signed base scope is intentional and still exists.
	 *
	 * Zero is the explicit all-products scope. Any positive ID must remain an
	 * extant term in the signed taxonomy; it is never coerced back to zero.
	 *
	 * @param array $settings Sanitized settings.
	 * @return bool
	 */
	private static function has_valid_base_scope( $settings ) {
		$base_term_id = isset( $settings['base_term_id'] ) ? absint( $settings['base_term_id'] ) : 0;
		if ( 0 === $base_term_id ) {
			return true;
		}

		$taxonomy = isset( $settings['taxonomy'] ) ? (string) $settings['taxonomy'] : '';
		return self::term_belongs_to_taxonomy( $base_term_id, $taxonomy );
	}

	/**
	 * Whether an ID is an extant term in the expected taxonomy.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	private static function term_belongs_to_taxonomy( $term_id, $taxonomy ) {
		$term = get_term( absint( $term_id ), $taxonomy );
		return $term instanceof WP_Term && $taxonomy === $term->taxonomy;
	}

	/**
	 * Sanitize the WooCommerce orderby query variable.
	 *
	 * @param mixed $orderby Orderby.
	 * @return string
	 */
	private static function sanitize_orderby( $orderby ) {
		$orderby = is_scalar( $orderby ) ? sanitize_key( (string) $orderby ) : '';
		return array_key_exists( $orderby, self::sorting_options() ) ? $orderby : 'menu_order';
	}

	/**
	 * Standard catalog sorting choices.
	 *
	 * @return array
	 */
	private static function sorting_options() {
		return array(
			'menu_order' => __( 'Default sorting', 'aomark-for-woocommerce' ),
			'popularity' => __( 'Sort by popularity', 'aomark-for-woocommerce' ),
			'rating'     => __( 'Sort by average rating', 'aomark-for-woocommerce' ),
			'date'       => __( 'Sort by latest', 'aomark-for-woocommerce' ),
			'price'      => __( 'Sort by price: low to high', 'aomark-for-woocommerce' ),
			'price-desc' => __( 'Sort by price: high to low', 'aomark-for-woocommerce' ),
			'title'      => __( 'Sort by name: A to Z', 'aomark-for-woocommerce' ),
			'title-desc' => __( 'Sort by name: Z to A', 'aomark-for-woocommerce' ),
		);
	}

	/**
	 * Recursively render a bounded category tree.
	 *
	 * @param array $children Terms keyed by parent.
	 * @param int   $parent Parent ID.
	 * @param int   $active Active term.
	 * @param array $ancestors Active ancestors.
	 * @param array $settings Settings.
	 * @param array $term_counts WooCommerce catalog-visible counts keyed by term ID.
	 * @param array $state Catalog state.
	 * @param int   $depth Current depth.
	 * @return void
	 */
	private static function render_term_branch( $children, $parent, $active, $ancestors, $settings, $term_counts, $state, $depth ) {
		if ( $depth > $settings['category_depth'] || empty( $children[ $parent ] ) ) {
			return;
		}

		foreach ( $children[ $parent ] as $term ) {
			$is_current  = absint( $term->term_id ) === absint( $active );
			$is_ancestor = in_array( absint( $term->term_id ), $ancestors, true );
			$link_state            = $state;
			$link_state['page']    = 1;
			$link_state['term_id'] = absint( $term->term_id );
			$link                  = self::build_state_url( $settings, $link_state );

			echo '<li class="aomark-wc-catalog__category-item">';
			echo '<a class="aomark-wc-catalog__category-link'
				. ( $is_current ? ' is-current' : '' )
				. ( $is_ancestor ? ' is-ancestor' : '' )
				. '" data-term-id="' . esc_attr( $term->term_id ) . '" href="' . esc_url( $link ) . '"'
				. ( $is_current ? ' aria-current="page"' : '' ) . '>';
			echo '<span>' . esc_html( $term->name ) . '</span>';
			if ( $settings['show_category_count'] && isset( $term_counts[ $term->term_id ] ) ) {
				$count = absint( $term_counts[ $term->term_id ] );
				echo '<span class="aomark-wc-catalog__category-count" aria-label="'
					. esc_attr(
						sprintf(
							/* translators: %d: number of products. */
							_n( '%d product', '%d products', $count, 'aomark-for-woocommerce' ),
							$count
						)
					)
					. '">' . esc_html( $count ) . '</span>';
			}
			echo '</a>';

			if ( ! empty( $children[ $term->term_id ] ) && $depth < $settings['category_depth'] ) {
				echo '<ul class="aomark-wc-catalog__category-list aomark-wc-catalog__category-list--nested">';
				self::render_term_branch( $children, absint( $term->term_id ), $active, $ancestors, $settings, $term_counts, $state, $depth + 1 );
				echo '</ul>';
			}
			echo '</li>';
		}
	}

	/**
	 * Return counts that use the same catalog-visibility and stock policy as the
	 * product query. WooCommerce maintains these counts for its public catalog
	 * taxonomies. Counts are intentionally omitted when a widget overrides the
	 * global stock policy, when the taxonomy has no WooCommerce count cache, or
	 * when password-protected products could make the cached total ambiguous.
	 *
	 * @param array $terms Terms returned for the filter.
	 * @param array $settings Sanitized settings.
	 * @return array
	 */
	private static function get_catalog_term_counts( $terms, $settings ) {
		if (
			! $settings['show_category_count']
			|| 'inherit' !== $settings['hide_out_of_stock']
			|| empty( $terms )
		) {
			return array();
		}

		$valid_taxonomies = apply_filters(
			'woocommerce_change_term_counts', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Applying WooCommerce's public core filter.
			array( 'product_cat', 'product_tag', 'product_brand' )
		);
		if ( ! in_array( $settings['taxonomy'], (array) $valid_taxonomies, true ) ) {
			return array();
		}
		if ( self::has_password_protected_products() ) {
			return array();
		}

		$counts = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term || $settings['taxonomy'] !== $term->taxonomy ) {
				continue;
			}

			$count = get_term_meta( $term->term_id, 'product_count_' . $term->taxonomy, true );
			if ( '' !== $count ) {
				$counts[ $term->term_id ] = absint( $count );
			}
		}

		return $counts;
	}

	/**
	 * Detect a case WooCommerce's cached public term counts cannot represent.
	 *
	 * @return bool
	 */
	private static function has_password_protected_products() {
		static $has_protected_products = null;

		if ( null === $has_protected_products ) {
			$product_ids = get_posts(
				array(
					'post_type'              => 'product',
					'post_status'            => 'publish',
					'has_password'           => true,
					'posts_per_page'         => 1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			$has_protected_products = ! empty( $product_ids );
		}

		return $has_protected_products;
	}

	/**
	 * Compact pagination window.
	 *
	 * @param int $current  Current page.
	 * @param int $max      Maximum.
	 * @param int $mid_size Number of pages on each side of the current page.
	 * @param int $end_size Number of pages shown at each edge.
	 * @return array
	 */
	private static function pagination_window( $current, $max, $mid_size, $end_size ) {
		$current  = min( $max, max( 1, absint( $current ) ) );
		$mid_size = max( 0, min( 3, absint( $mid_size ) ) );
		$end_size = max( 1, min( 3, absint( $end_size ) ) );

		if ( $max <= ( 2 * $end_size ) + ( 2 * $mid_size ) + 3 ) {
			return range( 1, $max );
		}

		$visible = array();
		for ( $page = 1; $page <= $end_size; $page++ ) {
			$visible[ $page ] = true;
		}
		for ( $page = max( 1, $current - $mid_size ); $page <= min( $max, $current + $mid_size ); $page++ ) {
			$visible[ $page ] = true;
		}
		for ( $page = max( 1, $max - $end_size + 1 ); $page <= $max; $page++ ) {
			$visible[ $page ] = true;
		}

		$pages       = array();
		$previous    = 0;
		$page_numbers = array_keys( $visible );
		sort( $page_numbers, SORT_NUMERIC );
		foreach ( $page_numbers as $page ) {
			if ( $previous > 0 && $page > $previous + 1 ) {
				$pages[] = 'gap';
			}
			$pages[] = $page;
			$previous = $page;
		}

		return $pages;
	}

	/**
	 * Return term URL or signed catalog root.
	 *
	 * @param array $settings Settings.
	 * @param int   $term_id Term ID.
	 * @return string
	 */
	private static function get_term_or_catalog_url( $settings, $term_id ) {
		$scope     = isset( $settings['url_scope'] ) ? (string) $settings['url_scope'] : '';
		$is_scoped = '' !== $scope;
		$url       = $is_scoped ? $settings['document_url'] : '';

		if ( ! $is_scoped && absint( $term_id ) > 0 ) {
			$link = get_term_link( absint( $term_id ), $settings['taxonomy'] );
			if ( ! is_wp_error( $link ) ) {
				$url = $link;
			}
		}

		if ( '' === $url ) {
			$url = $settings['catalog_url'];
		}

		$query = array_merge(
			$settings['passthrough_query'],
			$settings['document_state_query']
		);
		$term_key = self::get_state_query_key( self::TERM_QUERY_KEY, $settings );
		$page_key = self::get_state_query_key( self::PAGE_QUERY_KEY, $settings );
		$search_key = self::get_state_query_key( self::SEARCH_QUERY_KEY, $settings );
		$orderby_key = self::get_state_query_key( self::ORDERBY_QUERY_KEY, $settings );

		unset( $query[ $term_key ], $query[ $page_key ], $query[ $search_key ], $query[ $orderby_key ] );
		if ( $is_scoped && absint( $term_id ) !== absint( $settings['base_term_id'] ) ) {
			$query[ $term_key ] = absint( $term_id );
		}

		return empty( $query ) ? $url : add_query_arg( $query, $url );
	}

	/**
	 * Capture validated owner and scoped catalog state for cross-widget links.
	 *
	 * Each widget removes and rebuilds its own state keys. Keeping the other
	 * instances' bounded keys lets no-JavaScript and modified-click navigation
	 * retain independent catalog state across a full document request.
	 *
	 * @return array
	 */
	private static function capture_document_state_query() {
		// Public read-only URL state does not require a nonce.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$query = isset( $_GET ) && is_array( $_GET ) ? wp_unslash( $_GET ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return self::sanitize_document_state_query( $query );
	}

	/**
	 * Validate document-level catalog query state without applying it to a query.
	 *
	 * @param mixed $query Raw query parameters.
	 * @return array
	 */
	private static function sanitize_document_state_query( $query ) {
		if ( ! is_array( $query ) ) {
			return array();
		}

		$sanitized = array();
		$total_bytes = 0;
		foreach ( $query as $key => $value ) {
			if (
				count( $sanitized ) >= self::MAX_DOCUMENT_STATE_ARGS
				|| ! is_string( $key )
				|| ! is_scalar( $value )
			) {
				continue;
			}

			$key  = strtolower( $key );
			$type = '';
			if ( self::PAGE_QUERY_KEY === $key ) {
				$type = 'page';
			} elseif ( self::SEARCH_QUERY_KEY === $key ) {
				$type = 'search';
			} elseif ( self::ORDERBY_QUERY_KEY === $key ) {
				$type = 'orderby';
			} elseif ( preg_match( '/^aomark_(term|page|search|orderby)_[a-z0-9_-]{1,24}$/D', $key, $matches ) ) {
				$type = $matches[1];
			}

			if ( '' === $type ) {
				continue;
			}

			if ( 'term' === $type ) {
				$sanitized_value = absint( $value );
			} elseif ( 'page' === $type ) {
				$sanitized_value = max( 1, min( self::MAX_PAGE, absint( $value ) ) );
			} elseif ( 'search' === $type ) {
				$sanitized_value = self::sanitize_search( sanitize_text_field( (string) $value ) );
			} else {
				$sanitized_value = self::sanitize_orderby( sanitize_key( (string) $value ) );
			}

			$pair_bytes = self::query_pair_bytes( $key, $sanitized_value );
			if ( $total_bytes + $pair_bytes > self::MAX_DOCUMENT_STATE_BYTES ) {
				continue;
			}
			$sanitized[ $key ] = $sanitized_value;
			$total_bytes      += $pair_bytes;
		}

		return $sanitized;
	}

	/**
	 * Capture bounded, non-state query parameters from the initial document URL.
	 *
	 * @return array
	 */
	private static function capture_passthrough_query() {
		/*
		 * The current public URL is not a mutation. The complete input is unslashed
		 * here, then immediately reduced to a bounded scalar allowlist below.
		 */
		// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$query = isset( $_GET ) && is_array( $_GET ) ? wp_unslash( $_GET ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return self::sanitize_passthrough_query( $query );
	}

	/**
	 * Keep benign scalar integration/tracking parameters without carrying WordPress,
	 * WooCommerce, security-token, preview, or catalog-state parameters forward.
	 *
	 * @param mixed $query Raw query parameters.
	 * @return array
	 */
	private static function sanitize_passthrough_query( $query ) {
		if ( ! is_array( $query ) ) {
			return array();
		}

		$sanitized = array();
		$total_bytes = 0;
		foreach ( $query as $key => $value ) {
			if ( count( $sanitized ) >= self::MAX_PASSTHROUGH_ARGS || ! is_string( $key ) || ! is_scalar( $value ) ) {
				continue;
			}
			if (
				strlen( $key ) > self::MAX_QUERY_KEY_LENGTH
				|| ! preg_match( '/^[A-Za-z0-9_-]+$/D', $key )
				|| self::is_reserved_query_key( $key )
			) {
				continue;
			}

			$sanitized_value = self::truncate_text_bytes(
				self::truncate_text(
					sanitize_text_field( (string) $value ),
					self::MAX_QUERY_VALUE_LENGTH
				),
				self::MAX_QUERY_VALUE_BYTES
			);
			$pair_bytes = self::query_pair_bytes( $key, $sanitized_value );
			if ( $total_bytes + $pair_bytes > self::MAX_PASSTHROUGH_BYTES ) {
				continue;
			}
			$sanitized[ $key ] = $sanitized_value;
			$total_bytes      += $pair_bytes;
		}

		return $sanitized;
	}

	/**
	 * Whether a query key represents owned state, an identity/mutation parameter,
	 * or sensitive request material that must never be propagated.
	 *
	 * @param string $key Query key.
	 * @return bool
	 */
	private static function is_reserved_query_key( $key ) {
		$key = strtolower( $key );
		$reserved = array(
			's',
			'post_type',
			'orderby',
			'aomark_term',
			'aomark_page',
			'aomark_search',
			'paged',
			'page',
			'p',
			'page_id',
			'attachment_id',
			'author',
			'author_name',
			'name',
			'product',
			'product_cat',
			'product_tag',
			'taxonomy',
			'term',
			'action',
			'add-to-cart',
			'remove_item',
			'undo_item',
			'wc-ajax',
			'_wpnonce',
			'_wp_http_referer',
			'nonce',
			'security',
			'token',
			'password',
			'key',
			'api_key',
			'signature',
			'sig',
			'session',
			'session_id',
			'auth',
			'code',
			'preview',
			'preview_id',
			'preview_nonce',
			'elementor-preview',
			'customize_changeset_uuid',
			'customize_theme',
			'redirect_to',
			'rest_route',
			'doing_wp_cron',
			'apply_coupon',
			'coupon_code',
			'download_file',
			'order',
			'order-received',
			'pay_for_order',
			'min_price',
			'max_price',
			'rating_filter',
		);

		if (
			in_array( $key, $reserved, true )
			|| 0 === strpos( $key, '_' )
			|| 0 === strpos( $key, 'aomark_term_' )
			|| 0 === strpos( $key, 'aomark_page_' )
			|| 0 === strpos( $key, 'aomark_search_' )
			|| 0 === strpos( $key, 'aomark_orderby_' )
			|| 0 === strpos( $key, 'pa_' )
			|| 0 === strpos( $key, 'filter_' )
			|| 0 === strpos( $key, 'query_type_' )
			|| false !== strpos( $key, 'nonce' )
			|| false !== strpos( $key, 'password' )
			|| false !== strpos( $key, 'secret' )
			|| false !== strpos( $key, 'token' )
			|| 0 === strpos( $key, 'oauth' )
		) {
			return true;
		}

		static $taxonomy_query_vars = null;
		if ( null === $taxonomy_query_vars ) {
			$taxonomy_query_vars = array();
			foreach ( get_taxonomies( array(), 'objects' ) as $taxonomy ) {
				if ( $taxonomy instanceof WP_Taxonomy && is_string( $taxonomy->query_var ) ) {
					$taxonomy_query_vars[] = strtolower( $taxonomy->query_var );
				}
			}
		}

		return in_array( $key, $taxonomy_query_vars, true );
	}

	/**
	 * Return the state query key for the document owner or a scoped local widget.
	 *
	 * @param string $base_key Owner query key.
	 * @param array  $settings Sanitized catalog settings.
	 * @return string
	 */
	private static function get_state_query_key( $base_key, $settings ) {
		$scope = isset( $settings['url_scope'] ) && is_scalar( $settings['url_scope'] )
			? substr( sanitize_key( (string) $settings['url_scope'] ), 0, self::MAX_URL_SCOPE_LENGTH )
			: '';
		if ( '' === $scope ) {
			return $base_key;
		}

		$scoped_base = self::ORDERBY_QUERY_KEY === $base_key ? 'aomark_orderby' : $base_key;
		return substr( $scoped_base . '_' . $scope, 0, self::MAX_QUERY_KEY_LENGTH );
	}

	/**
	 * Preserve base-query routes and signed passthrough values in GET forms.
	 *
	 * Browsers replace, rather than merge, an action query during GET submission.
	 * Mirroring server-created scalar query fields keeps plain-permalink shop and
	 * taxonomy routes functional without trusting arbitrary request arrays.
	 *
	 * @param string $action Form action URL.
	 * @return string
	 */
	private static function get_action_query_hidden_inputs( $action ) {
		$parts = wp_parse_url( $action );
		if ( ! is_array( $parts ) || empty( $parts['query'] ) ) {
			return '';
		}

		$query = array();
		parse_str( $parts['query'], $query );
		$html = '';
		$count = 0;
		foreach ( $query as $key => $value ) {
			if (
				$count >= self::MAX_PASSTHROUGH_ARGS + 4
				|| ! is_string( $key )
				|| ! is_scalar( $value )
				|| ! preg_match( '/^[A-Za-z0-9_-]+$/D', $key )
			) {
				continue;
			}
			$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
			$count++;
		}
		return $html;
	}

	/**
	 * Return WooCommerce shop URL with safe fallback.
	 *
	 * @return string
	 */
	private static function get_shop_url() {
		$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		if ( ! $url ) {
			$url = get_post_type_archive_link( 'product' );
		}
		return $url ? $url : home_url( '/' );
	}

	/**
	 * Resolve the stable route of the current document without visitor state.
	 *
	 * @return string
	 */
	private static function get_current_document_url() {
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return self::get_shop_url();
		}

		if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
			$queried = get_queried_object();
			if ( $queried instanceof WP_Term ) {
				$link = get_term_link( $queried );
				if ( ! is_wp_error( $link ) ) {
					return $link;
				}
			}
		}

		if ( is_singular() ) {
			$permalink = get_permalink();
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}

		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
			$archive   = is_string( $post_type ) ? get_post_type_archive_link( $post_type ) : '';
			if ( is_string( $archive ) && '' !== $archive ) {
				return $archive;
			}
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$queried = get_queried_object();
			if ( $queried instanceof WP_Term ) {
				$link = get_term_link( $queried );
				if ( ! is_wp_error( $link ) ) {
					return $link;
				}
			}
		}

		if ( is_author() ) {
			$author_id = get_queried_object_id();
			$link      = $author_id > 0 ? get_author_posts_url( $author_id ) : '';
			if ( is_string( $link ) && '' !== $link ) {
				return $link;
			}
		}

		if ( is_date() ) {
			$year  = absint( get_query_var( 'year' ) );
			$month = absint( get_query_var( 'monthnum' ) );
			$day   = absint( get_query_var( 'day' ) );
			if ( $year > 0 && $month > 0 && $day > 0 ) {
				return get_day_link( $year, $month, $day );
			}
			if ( $year > 0 && $month > 0 ) {
				return get_month_link( $year, $month );
			}
			if ( $year > 0 ) {
				return get_year_link( $year );
			}
		}

		if ( is_search() ) {
			return get_search_link( get_search_query( false ) );
		}

		if ( is_home() ) {
			$posts_page_id = absint( get_option( 'page_for_posts' ) );
			$posts_page    = $posts_page_id > 0 ? get_permalink( $posts_page_id ) : '';
			return is_string( $posts_page ) && '' !== $posts_page ? $posts_page : home_url( '/' );
		}

		return home_url( '/' );
	}

	/**
	 * Encode the complete effective settings used by both SSR and AJAX.
	 *
	 * @param array $settings Sanitized settings.
	 * @return string|false
	 */
	private static function encode_descriptor( $settings ) {
		return wp_json_encode(
			array(
				'schema'   => 1,
				'settings' => $settings,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
	}

	/**
	 * Whether encoded descriptor bytes satisfy the public endpoint contract.
	 *
	 * @param mixed $descriptor Encoded descriptor.
	 * @return bool
	 */
	private static function descriptor_is_within_limit( $descriptor ) {
		return is_string( $descriptor )
			&& '' !== $descriptor
			&& strlen( $descriptor ) <= self::MAX_DESCRIPTOR_BYTES;
	}

	/**
	 * Functional text fields carried in the signed descriptor.
	 *
	 * @return array
	 */
	private static function descriptor_text_keys() {
		return array(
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
		);
	}

	/**
	 * Validate parsed POST shape and bytes without reading php://input.
	 *
	 * CONTENT_LENGTH remains a cheap encoded-body pre-check, while this guard
	 * independently bounds the actual decoded scalar values WordPress exposes.
	 *
	 * @return string Empty string when valid; otherwise "invalid" or "too_large".
	 */
	private static function validate_post_payload() {
		/*
		 * This is a public, read-only request. It is shape/size validation, not a
		 * nonce check; immutable configuration is authenticated separately below.
		 */
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$post = isset( $_POST ) && is_array( $_POST ) ? $_POST : array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( count( $post ) > self::MAX_POST_FIELDS ) {
			return 'invalid';
		}

		$field_limits = array(
			'action'     => 64,
			'descriptor' => self::MAX_POST_DESCRIPTOR_BYTES,
			'signature'  => 64,
			'page'       => 10,
			'term_id'    => 20,
			'search'     => self::MAX_SEARCH_BYTES,
			'orderby'    => 32,
		);
		$total_bytes = 0;

		foreach ( $post as $key => $value ) {
			if ( ! is_string( $key ) || ! array_key_exists( $key, $field_limits ) || ! is_scalar( $value ) ) {
				return 'invalid';
			}

			$value       = (string) wp_unslash( $value );
			$value_bytes = strlen( $value );
			if ( $value_bytes > $field_limits[ $key ] ) {
				return 'too_large';
			}

			$total_bytes += strlen( $key ) + $value_bytes;
			if ( $total_bytes > self::MAX_PARSED_POST_BYTES ) {
				return 'too_large';
			}
		}

		return '';
	}

	/**
	 * Approximate JSON storage bytes for one already-sanitized query pair.
	 *
	 * @param string       $key Query key.
	 * @param scalar|null  $value Query value.
	 * @return int
	 */
	private static function query_pair_bytes( $key, $value ) {
		return strlen( (string) $key ) + strlen( (string) $value ) + 6;
	}

	/**
	 * Read one scalar POST value without allowing array-shape surprises.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function post_scalar( $key ) {
		/*
		 * This public endpoint is intentionally nonce-free and read-only. Descriptor
		 * bytes must remain unchanged until HMAC verification; visitor state is
		 * bounded and sanitized by sanitize_state() before it reaches a query.
		 */
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
			return '';
		}
		$value = (string) wp_unslash( $_POST[ $key ] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return $value;
	}

	/**
	 * Bound and sanitize search input.
	 *
	 * @param string $search Search.
	 * @return string
	 */
	private static function sanitize_search( $search ) {
		return self::truncate_text_bytes(
			self::truncate_text( sanitize_text_field( $search ), self::MAX_SEARCH_LENGTH ),
			self::MAX_SEARCH_BYTES
		);
	}

	/**
	 * Truncate user-facing scalar text without leaving invalid UTF-8 when the
	 * optional mbstring extension is unavailable.
	 *
	 * @param string $text Text.
	 * @param int    $length Maximum character/byte length.
	 * @return string
	 */
	private static function truncate_text( $text, $length ) {
		$length = max( 0, absint( $length ) );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( (string) $text, 0, $length );
		}

		return wp_check_invalid_utf8( substr( (string) $text, 0, $length ), true );
	}

	/**
	 * Bound a UTF-8 string by transport bytes without returning a partial codepoint.
	 *
	 * @param string $text Text.
	 * @param int    $bytes Maximum bytes.
	 * @return string
	 */
	private static function truncate_text_bytes( $text, $bytes ) {
		$text  = (string) $text;
		$bytes = max( 0, absint( $bytes ) );
		if ( strlen( $text ) <= $bytes ) {
			return $text;
		}

		if ( function_exists( 'mb_strcut' ) ) {
			return mb_strcut( $text, 0, $bytes, 'UTF-8' );
		}

		return wp_check_invalid_utf8( substr( $text, 0, $bytes ), true );
	}

	/**
	 * Convert switches to booleans.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( $value, array( 'yes', '1', 1, true ), true );
	}

	/**
	 * Signing key scoped to this public descriptor.
	 *
	 * @return string
	 */
	private static function signing_key() {
		return wp_salt( 'auth' ) . '|aomark-for-woocommerce|catalog-v1';
	}

	/**
	 * Sign one descriptor for this exact network/blog/site context.
	 *
	 * @param string $descriptor Exact JSON descriptor bytes.
	 * @return string
	 */
	private static function sign_descriptor( $descriptor ) {
		return hash_hmac(
			'sha256',
			'catalog:v1:' . self::signing_context() . ':' . $descriptor,
			self::signing_key()
		);
	}

	/**
	 * Stable site identity that prevents cross-blog descriptor replay.
	 *
	 * Direct option values avoid request-scheme variation while still changing
	 * whenever the current site's canonical WordPress URLs or blog identity do.
	 *
	 * @return string
	 */
	private static function signing_context() {
		$network_id = function_exists( 'get_current_network_id' ) ? absint( get_current_network_id() ) : 0;
		$blog_id    = function_exists( 'get_current_blog_id' ) ? absint( get_current_blog_id() ) : 0;
		$home       = (string) get_option( 'home', '' );
		$site_url   = (string) get_option( 'siteurl', '' );

		return 'network=' . $network_id
			. '|blog=' . $blog_id
			. '|home=' . hash( 'sha256', $home )
			. '|site=' . hash( 'sha256', $site_url );
	}
}
