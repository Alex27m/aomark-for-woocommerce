<?php
/**
 * Cart link and cart count shortcodes.
 *
 * @package VeltomCatalogWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Veltom_Catalog_Widgets_Cart_Shortcodes {
	/**
	 * Whether inline CSS has already been printed for this request.
	 *
	 * @var bool
	 */
	private static $style_printed = false;

	/**
	 * Register shortcodes and WooCommerce fragments.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'veltom_cart_count', array( __CLASS__, 'cart_count_shortcode' ) );
		add_shortcode( 'veltom_cart_link', array( __CLASS__, 'cart_link_shortcode' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragments' ) );
	}

	/**
	 * Render a standalone cart count bubble.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function cart_count_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'hide_empty' => 'yes',
				'class'      => '',
			),
			$atts,
			'veltom_cart_count'
		);

		$hide_empty = self::to_bool( $atts['hide_empty'] );
		$class      = sanitize_html_class( $atts['class'] );

		$style = self::maybe_print_style();

		return $style . self::get_count_html( $hide_empty, $class );
	}

	/**
	 * Render a complete cart link with a count bubble.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function cart_link_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'text'       => 'Vaša Korpa',
				'hide_empty' => 'yes',
				'class'      => '',
			),
			$atts,
			'veltom_cart_link'
		);

		$cart_url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/korpa/' );
		$text       = sanitize_text_field( $atts['text'] );
		$hide_empty = self::to_bool( $atts['hide_empty'] );
		$extra      = sanitize_html_class( $atts['class'] );
		$classes    = trim( 'veltom-cart-link' . ( $extra ? ' ' . $extra : '' ) );

		$style = self::maybe_print_style();

		return $style . sprintf(
			'<a class="%1$s" href="%2$s" aria-label="%3$s"><span class="veltom-cart-link__text">%4$s</span>%5$s</a>',
			esc_attr( $classes ),
			esc_url( $cart_url ),
			esc_attr__( 'Otvori korpu', 'veltom-catalog-widgets' ),
			esc_html( $text ),
			self::get_count_html( $hide_empty )
		);
	}

	/**
	 * Add cart count to WooCommerce fragments so AJAX add to cart updates the bubble.
	 *
	 * @param array $fragments Existing fragments.
	 * @return array
	 */
	public static function cart_fragments( $fragments ) {
		$fragments['span.veltom-cart-count'] = self::get_count_html( true );

		return $fragments;
	}

	/**
	 * Build cart count HTML.
	 *
	 * @param bool   $hide_empty Hide visually when count is zero.
	 * @param string $extra_class Optional extra class.
	 * @return string
	 */
	private static function get_count_html( $hide_empty = true, $extra_class = '' ) {
		$count   = self::get_cart_count();
		$classes = array( 'veltom-cart-count' );

		if ( $hide_empty && $count < 1 ) {
			$classes[] = 'is-empty';
		}

		if ( $extra_class ) {
			$classes[] = $extra_class;
		}

		return sprintf(
			'<span class="%1$s" data-cart-count="%2$d" aria-live="polite" aria-label="%3$s">%2$d</span>',
			esc_attr( implode( ' ', $classes ) ),
			absint( $count ),
			esc_attr( sprintf( _n( '%d proizvod u korpi', '%d proizvoda u korpi', $count, 'veltom-catalog-widgets' ), $count ) )
		);
	}

	/**
	 * Get current WooCommerce cart quantity.
	 *
	 * @return int
	 */
	private static function get_cart_count() {
		if ( ! function_exists( 'WC' ) ) {
			return 0;
		}

		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) && ! is_admin() ) {
			wc_load_cart();
		}

		return WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	}

	/**
	 * Return minimal scoped CSS for the shortcodes.
	 * Existing catalog/archive styles are untouched.
	 *
	 * @return string
	 */
	private static function maybe_print_style() {
		if ( self::$style_printed ) {
			return '';
		}

		self::$style_printed = true;

		$css = '.veltom-cart-link{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:.35em}.veltom-cart-count{position:absolute;top:-8px;right:-8px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#6a9f18;color:#fff;font-size:11px;font-weight:700;line-height:18px;text-align:center;box-sizing:border-box;z-index:2}.veltom-cart-count.is-empty{display:none}';

		return '<style id="veltom-cart-shortcodes-css">' . esc_html( $css ) . '</style>';
	}

	/**
	 * Convert shortcode-style boolean values.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = strtolower( (string) $value );

		return in_array( $value, array( '1', 'yes', 'true', 'on' ), true );
	}
}
