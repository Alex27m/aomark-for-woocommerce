<?php
/**
 * Main plugin bootstrap.
 *
 * @package VeltomCatalogWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Veltom_Catalog_Widgets_Plugin {
	/**
	 * Plugin singleton instance.
	 *
	 * @var Veltom_Catalog_Widgets_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Veltom_Catalog_Widgets_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		require_once VELTOM_CATALOG_WIDGETS_PATH . 'includes/class-ajax.php';
		require_once VELTOM_CATALOG_WIDGETS_PATH . 'includes/class-cart-shortcodes.php';

		Veltom_Catalog_Widgets_Ajax::init();
		Veltom_Catalog_Widgets_Cart_Shortcodes::init();

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_filter( 'wc_add_to_cart_message_html', array( $this, 'suppress_single_product_add_to_cart_notice' ), 10, 3 );
	}

	/**
	 * Register frontend assets.
	 *
	 * @return void
	 */
	public function register_assets() {
		$css_path = VELTOM_CATALOG_WIDGETS_PATH . 'assets/css/catalog.css';
		$js_path  = VELTOM_CATALOG_WIDGETS_PATH . 'assets/js/catalog.js';

		$css_version = file_exists( $css_path ) ? (string) filemtime( $css_path ) : VELTOM_CATALOG_WIDGETS_VERSION;
		$js_version  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : VELTOM_CATALOG_WIDGETS_VERSION;

		if ( ! wp_style_is( 'veltom-catalog-widgets', 'registered' ) ) {
			wp_register_style(
				'veltom-catalog-widgets',
				VELTOM_CATALOG_WIDGETS_URL . 'assets/css/catalog.css',
				array(),
				$css_version
			);
		}

		if ( ! wp_script_is( 'veltom-catalog-widgets', 'registered' ) ) {
			wp_register_script(
				'veltom-catalog-widgets',
				VELTOM_CATALOG_WIDGETS_URL . 'assets/js/catalog.js',
				array(),
				$js_version,
				true
			);
		}

		wp_localize_script(
			'veltom-catalog-widgets',
			'VeltomCatalogConfig',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'veltom_catalog_nonce' ),
				'i18n'    => array(
					'loading' => esc_html__( 'Učitavanje...', 'veltom-catalog-widgets' ),
					'adding'  => esc_html__( 'Dodavanje...', 'veltom-catalog-widgets' ),
					'added'   => esc_html__( 'Dodato!', 'veltom-catalog-widgets' ),
					'error'   => esc_html__( 'Došlo je do greške. Pokušajte ponovo.', 'veltom-catalog-widgets' ),
				),
			)
		);
	}

	/**
	 * Register Elementor widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widgets( $widgets_manager ) {
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once VELTOM_CATALOG_WIDGETS_PATH . 'includes/class-elementor-widget-product-archive.php';
		require_once VELTOM_CATALOG_WIDGETS_PATH . 'includes/class-elementor-widget-cart-button.php';

		$widgets_manager->register( new Veltom_Catalog_Widgets_Elementor_Product_Archive() );
		$widgets_manager->register( new Veltom_Catalog_Widgets_Elementor_Cart_Button() );
	}


	/**
	 * Hide WooCommerce success notice after adding products to cart on single product pages.
	 *
	 * This keeps validation/error notices intact, but removes the large success banner because
	 * the header cart bubble already confirms that the product was added.
	 *
	 * @param string $message  Add to cart success message HTML.
	 * @param array  $products Added products data.
	 * @param bool   $show_qty Whether quantity should be shown.
	 * @return string
	 */
	public function suppress_single_product_add_to_cart_notice( $message, $products, $show_qty ) {
		if ( function_exists( 'is_product' ) && is_product() ) {
			return '';
		}

		return $message;
	}

	/**
	 * Show admin dependency notices.
	 *
	 * @return void
	 */
	public function admin_notices() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( ! did_action( 'elementor/loaded' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Veltom Catalog Widgets:</strong> Elementor mora biti aktivan da bi custom widget bio dostupan.</p></div>';
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Veltom Catalog Widgets:</strong> WooCommerce mora biti aktivan da bi katalog prikazivao proizvode.</p></div>';
		}
	}
}
