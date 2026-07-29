<?php
/**
 * Plugin bootstrap and integration registration.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates the plugin without changing global WooCommerce presentation.
 */
final class Aomark_For_WooCommerce_Plugin {
	/**
	 * Singleton.
	 *
	 * @var Aomark_For_WooCommerce_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Whether assets have already been registered.
	 *
	 * @var bool
	 */
	private $assets_registered = false;

	/**
	 * Return the singleton instance.
	 *
	 * @return Aomark_For_WooCommerce_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Declare compatibility with WooCommerce storage/features used by this plugin.
	 *
	 * @return void
	 */
	public static function declare_woocommerce_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				AOMARK_FOR_WOOCOMMERCE_FILE,
				true
			);
		}
	}

	/**
	 * Set up integrations after all dependencies have loaded.
	 */
	private function __construct() {
		require_once AOMARK_FOR_WOOCOMMERCE_PATH . 'includes/class-catalog.php';
		require_once AOMARK_FOR_WOOCOMMERCE_PATH . 'includes/class-cart.php';

		Aomark_For_WooCommerce_Catalog::init();
		Aomark_For_WooCommerce_Cart::init();

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_shortcode_styles' ), 20 );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_elementor_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
	}

	/**
	 * Register, but do not globally enqueue, frontend assets.
	 *
	 * @return void
	 */
	public function register_assets() {
		if ( $this->assets_registered ) {
			return;
		}

		wp_register_style(
			'aomark-for-woocommerce',
			AOMARK_FOR_WOOCOMMERCE_URL . 'assets/css/catalog.css',
			array(),
			AOMARK_FOR_WOOCOMMERCE_VERSION
		);

		wp_register_script(
			'aomark-for-woocommerce-catalog',
			AOMARK_FOR_WOOCOMMERCE_URL . 'assets/js/catalog.js',
			array( 'jquery' ),
			AOMARK_FOR_WOOCOMMERCE_VERSION,
			true
		);

		wp_localize_script(
			'aomark-for-woocommerce-catalog',
			'AomarkWooConfig',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => 'aomark_wc_catalog_query',
				'i18n'    => array(
					'loading'       => esc_html__( 'Loading products…', 'aomark-for-woocommerce' ),
					'error'         => esc_html__( 'Products could not be loaded. Please try again.', 'aomark-for-woocommerce' ),
					'resultsLoaded' => esc_html__( 'Products updated.', 'aomark-for-woocommerce' ),
					'added'         => esc_html__( 'Added to cart', 'aomark-for-woocommerce' ),
					'openFilters'   => esc_html__( 'Open product filters', 'aomark-for-woocommerce' ),
					'closeFilters'  => esc_html__( 'Close product filters', 'aomark-for-woocommerce' ),
					'filtersDialog' => esc_html__( 'Product filters', 'aomark-for-woocommerce' ),
				),
			)
		);

		wp_register_script(
			'aomark-for-woocommerce-purchase',
			AOMARK_FOR_WOOCOMMERCE_URL . 'assets/js/purchase.js',
			array( 'jquery' ),
			AOMARK_FOR_WOOCOMMERCE_VERSION,
			true
		);

		$this->assets_registered = true;
	}

	/**
	 * Enqueue the catalog runtime and shared scoped styles.
	 *
	 * @return void
	 */
	public static function enqueue_catalog_assets() {
		$plugin = self::instance();
		$plugin->register_assets();

		wp_enqueue_style( 'aomark-for-woocommerce' );
		wp_enqueue_script( 'aomark-for-woocommerce-catalog' );
	}

	/**
	 * Enqueue only the assets needed by cart widgets and shortcodes.
	 *
	 * @param bool $needs_cart_fragments Whether live cart fragments are needed.
	 * @return void
	 */
	public static function enqueue_cart_assets( $needs_cart_fragments = false ) {
		$plugin = self::instance();
		$plugin->register_assets();

		wp_enqueue_style( 'aomark-for-woocommerce' );

		if ( $needs_cart_fragments && wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
			wp_enqueue_script( 'wc-cart-fragments' );
		}
	}

	/**
	 * Enqueue the purchase initializer and its optional WooCommerce variation runtime.
	 *
	 * The WooCommerce dependency is intentionally selected at render time because
	 * simple products and purchase-form-disabled widgets do not need it.
	 *
	 * @param bool $needs_variations Whether a variable purchase form was rendered.
	 * @return void
	 */
	public static function enqueue_purchase_assets( $needs_variations = false ) {
		$plugin = self::instance();
		$plugin->register_assets();

		wp_enqueue_style( 'aomark-for-woocommerce' );

		if ( $needs_variations && wp_script_is( 'wc-add-to-cart-variation', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}

		wp_enqueue_script( 'aomark-for-woocommerce-purchase' );
	}

	/**
	 * Ensure shortcode-only output has CSS available before wp_head is printed.
	 *
	 * Elementor widgets declare their own dependencies. Native shortcodes can run
	 * later during the content loop, so inspect the current document and common
	 * widget stores early while keeping the frontend script and cart fragments
	 * conditional on an actual render.
	 *
	 * @return void
	 */
	public function maybe_enqueue_shortcode_styles() {
		if ( is_admin() ) {
			return;
		}

		$needs_styles = false;
		$queried      = get_queried_object();
		if ( $queried instanceof WP_Post ) {
			$needs_styles = self::contains_cart_shortcode( $queried->post_content );

			if ( ! $needs_styles ) {
				$elementor_data = get_post_meta( $queried->ID, '_elementor_data', true );
				$needs_styles   = self::contains_cart_shortcode( is_string( $elementor_data ) ? $elementor_data : '' );
			}
		}

		if ( ! $needs_styles ) {
			$needs_styles = self::active_widget_has_cart_shortcode();
		}

		/**
		 * Allow dynamic template integrations to request the scoped shortcode CSS.
		 *
		 * @param bool $needs_styles Whether a known cart shortcode was detected.
		 */
		$needs_styles = (bool) apply_filters(
			'aomark_for_woocommerce_enqueue_shortcode_styles',
			$needs_styles
		);

		if ( $needs_styles ) {
			$this->register_assets();
			wp_enqueue_style( 'aomark-for-woocommerce' );
		}
	}

	/**
	 * Add a dedicated Elementor category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public function register_elementor_category( $elements_manager ) {
		$elements_manager->add_category(
			'aomark-woocommerce',
			array(
				'title' => esc_html__( 'Aomark WooCommerce', 'aomark-for-woocommerce' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	/**
	 * Register Elementor widgets only when both integrations are available.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widgets( $widgets_manager ) {
		if (
			! class_exists( 'WooCommerce' )
			|| ! did_action( 'elementor/loaded' )
			|| ! class_exists( '\Elementor\Widget_Base' )
		) {
			return;
		}

		require_once AOMARK_FOR_WOOCOMMERCE_PATH . 'includes/class-elementor-widget-product-catalog.php';
		require_once AOMARK_FOR_WOOCOMMERCE_PATH . 'includes/class-elementor-widget-cart-button.php';
		require_once AOMARK_FOR_WOOCOMMERCE_PATH . 'includes/class-elementor-widget-product-purchase.php';

		$widgets_manager->register( new Aomark_For_WooCommerce_Elementor_Product_Catalog() );
		$widgets_manager->register( new Aomark_For_WooCommerce_Elementor_Cart_Button() );
		$widgets_manager->register( new Aomark_For_WooCommerce_Elementor_Product_Purchase() );
	}

	/**
	 * Show dependency notices to administrators.
	 *
	 * @return void
	 */
	public function admin_notices() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$missing = array();

		if ( ! class_exists( 'WooCommerce' ) ) {
			$missing[] = esc_html__( 'WooCommerce', 'aomark-for-woocommerce' );
		}

		if ( ! did_action( 'elementor/loaded' ) ) {
			$missing[] = esc_html__( 'Elementor', 'aomark-for-woocommerce' );
		}

		if ( empty( $missing ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s:</strong> %2$s</p></div>',
			esc_html__( 'Aomark for WooCommerce', 'aomark-for-woocommerce' ),
			esc_html(
				sprintf(
					/* translators: %s: comma-separated dependency names. */
					__( 'Activate the required plugin(s): %s.', 'aomark-for-woocommerce' ),
					implode( ', ', $missing )
				)
			)
		);
	}

	/**
	 * Test content for either public cart shortcode.
	 *
	 * @param mixed $content Raw post, Elementor, or widget content.
	 * @return bool
	 */
	private static function contains_cart_shortcode( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return false;
		}

		return has_shortcode( $content, 'aomark_wc_cart_link' )
			|| has_shortcode( $content, 'aomark_wc_cart_count' );
	}

	/**
	 * Inspect only active core Text/Block widget instances, not stale options.
	 *
	 * @return bool
	 */
	private static function active_widget_has_cart_shortcode() {
		$sidebars = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $sidebars ) ) {
			return false;
		}
		unset( $sidebars['array_version'] );
		$sidebars = apply_filters(
			'sidebars_widgets', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Preserve WordPress core widget-state filtering.
			$sidebars
		);
		if ( ! is_array( $sidebars ) ) {
			return false;
		}

		$widget_options = array();
		foreach ( $sidebars as $sidebar_id => $widget_ids ) {
			if ( 'wp_inactive_widgets' === $sidebar_id || ! is_array( $widget_ids ) ) {
				continue;
			}

			foreach ( $widget_ids as $widget_id ) {
				if ( ! is_string( $widget_id ) || ! preg_match( '/^(text|block)-([0-9]+)$/D', $widget_id, $matches ) ) {
					continue;
				}

				$type     = $matches[1];
				$instance = absint( $matches[2] );
				if ( ! isset( $widget_options[ $type ] ) ) {
					$option = get_option( 'widget_' . $type, array() );
					$widget_options[ $type ] = is_array( $option ) ? $option : array();
				}

				if ( ! isset( $widget_options[ $type ][ $instance ] ) || ! is_array( $widget_options[ $type ][ $instance ] ) ) {
					continue;
				}

				$field   = 'text' === $type ? 'text' : 'content';
				$content = isset( $widget_options[ $type ][ $instance ][ $field ] )
					? $widget_options[ $type ][ $instance ][ $field ]
					: '';
				if ( self::contains_cart_shortcode( is_string( $content ) ? $content : '' ) ) {
					return true;
				}
			}
		}

		return false;
	}
}
