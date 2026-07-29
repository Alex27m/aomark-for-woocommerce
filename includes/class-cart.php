<?php
/**
 * Cart count/link rendering and shortcodes.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared cart service. Instance presentation stays outside replaceable fragments.
 */
class Aomark_For_WooCommerce_Cart {
	/**
	 * Register public shortcodes and the generic count fragment.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'aomark_wc_cart_count', array( __CLASS__, 'cart_count_shortcode' ) );
		add_shortcode( 'aomark_wc_cart_link', array( __CLASS__, 'cart_link_shortcode' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragments' ) );
	}

	/**
	 * Render a standalone live cart count.
	 *
	 * @param array $attributes Shortcode attributes.
	 * @return string
	 */
	public static function cart_count_shortcode( $attributes = array() ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return '';
		}

		$attributes = shortcode_atts(
			array(
				'hide_empty' => 'yes',
				'class'      => '',
			),
			is_array( $attributes ) ? $attributes : array(),
			'aomark_wc_cart_count'
		);

		Aomark_For_WooCommerce_Plugin::enqueue_cart_assets( true );

		return self::get_count_shell_html(
			self::to_bool( $attributes['hide_empty'] ),
			'',
			self::sanitize_classes( $attributes['class'] )
		);
	}

	/**
	 * Render a live cart link.
	 *
	 * @param array $attributes Shortcode attributes.
	 * @return string
	 */
	public static function cart_link_shortcode( $attributes = array() ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return '';
		}

		$attributes = shortcode_atts(
			array(
				'label'      => __( 'Cart', 'aomark-for-woocommerce' ),
				'aria_label' => __( 'View cart', 'aomark-for-woocommerce' ),
				'show_label' => 'yes',
				'show_icon'  => 'yes',
				'show_count' => 'yes',
				'hide_empty' => 'no',
				'url'        => '',
				'class'      => '',
			),
			is_array( $attributes ) ? $attributes : array(),
			'aomark_wc_cart_link'
		);

		$url = esc_url_raw( is_scalar( $attributes['url'] ) ? (string) $attributes['url'] : '' );
		if ( '' === $url ) {
			$url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
		}

		Aomark_For_WooCommerce_Plugin::enqueue_cart_assets( self::to_bool( $attributes['show_count'] ) );

		$class = trim( 'aomark-wc-cart-link ' . self::sanitize_classes( $attributes['class'] ) );
		$label = is_scalar( $attributes['label'] ) ? sanitize_text_field( (string) $attributes['label'] ) : '';
		$aria_label = is_scalar( $attributes['aria_label'] ) ? sanitize_text_field( (string) $attributes['aria_label'] ) : '';
		if ( '' === $aria_label ) {
			$aria_label = '' !== $label ? $label : __( 'View cart', 'aomark-for-woocommerce' );
		}

		$instance_id = wp_unique_id( 'aomark-wc-cart-link-' );
		$label_id    = $instance_id . '-label';
		$count_id    = $instance_id . '-count';
		$labelled_by = $label_id;
		if ( self::to_bool( $attributes['show_count'] ) ) {
			$labelled_by .= ' ' . $count_id;
		}

		$html  = '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" aria-labelledby="' . esc_attr( $labelled_by ) . '" data-hide-empty="'
			. ( self::to_bool( $attributes['hide_empty'] ) ? 'true' : 'false' )
			. '">';
		$html .= '<span id="' . esc_attr( $label_id ) . '" class="screen-reader-text">' . esc_html( $aria_label ) . '</span>';

		if ( self::to_bool( $attributes['show_icon'] ) ) {
			$html .= self::get_cart_icon_svg();
		}
		if ( self::to_bool( $attributes['show_label'] ) && '' !== $label ) {
			$html .= '<span class="aomark-wc-cart-link__label" aria-hidden="true">' . esc_html( $label ) . '</span>';
		}
		if ( self::to_bool( $attributes['show_count'] ) ) {
			$html .= self::get_count_shell_html(
				self::to_bool( $attributes['hide_empty'] ),
				$count_id
			);
		}

		$html .= '</a>';
		return $html;
	}

	/**
	 * Replace only the generic inner fragment so instance presentation survives.
	 *
	 * @param array $fragments WooCommerce fragments.
	 * @return array
	 */
	public static function cart_fragments( $fragments ) {
		if ( ! is_array( $fragments ) ) {
			$fragments = array();
		}

		$fragments['span.aomark-wc-cart-fragment'] = self::get_count_html();
		return $fragments;
	}

	/**
	 * Render a stable live region around the generic cart-count fragment.
	 *
	 * The shell remains in the document during WooCommerce fragment refreshes so
	 * assistive technology can observe its content change.
	 *
	 * @param bool   $hide_empty Hide the visual badge when the cart is empty.
	 * @param string $id         Optional instance ID used by aria-labelledby.
	 * @param string $class      Optional sanitized presentation classes.
	 * @return string
	 */
	public static function get_count_shell_html( $hide_empty = false, $id = '', $class = '' ) {
		$class      = trim( 'aomark-wc-cart-count-shell ' . self::sanitize_classes( $class ) );
		$id         = is_scalar( $id ) ? sanitize_html_class( (string) $id ) : '';
		$id_markup  = '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '';
		$hide_value = $hide_empty ? 'true' : 'false';

		return '<span class="' . esc_attr( $class ) . '"' . $id_markup
			. ' data-hide-empty="' . $hide_value . '" role="status" aria-live="polite" aria-atomic="true">'
			. self::get_count_html()
			. '</span>';
	}

	/**
	 * Render the generic replaceable cart-count fragment.
	 *
	 * @return string
	 */
	public static function get_count_html() {
		$count = self::get_cart_count();
		$text  = sprintf(
			/* translators: %d: number of items in cart. */
			_n( '%d item in cart', '%d items in cart', $count, 'aomark-for-woocommerce' ),
			$count
		);

		return '<span class="aomark-wc-cart-fragment">'
			. '<span class="aomark-wc-cart-count" data-count="' . esc_attr( $count ) . '" aria-hidden="true">'
			. esc_html( $count )
			. '</span>'
			. '<span class="screen-reader-text">'
			. esc_html( $text )
			. '</span>'
			. '</span>';
	}

	/**
	 * Get cart item quantity safely in frontend/editor contexts.
	 *
	 * @return int
	 */
	public static function get_cart_count() {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return 0;
		}

		return max( 0, absint( WC()->cart->get_cart_contents_count() ) );
	}

	/**
	 * Reusable cart icon.
	 *
	 * @return string
	 */
	public static function get_cart_icon_svg() {
		return '<span class="aomark-wc-cart-link__icon" aria-hidden="true">'
			. '<svg viewBox="0 0 24 24" width="24" height="24" focusable="false">'
			. '<path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM6.2 6l.9 2h10.8l-2.8 5H9.4L5.3 3H2v2h2l3.6 8.6-1.3 2.3A1.4 1.4 0 0 0 7.5 18H20v-2H8l1.1-2h6a2 2 0 0 0 1.8-1.1l3.6-6.5A1 1 0 0 0 19.6 5H6.2Z"/>'
			. '</svg></span>';
	}

	/**
	 * Sanitize a user-supplied class list.
	 *
	 * @param mixed $classes Classes.
	 * @return string
	 */
	private static function sanitize_classes( $classes ) {
		if ( ! is_scalar( $classes ) ) {
			return '';
		}

		$classes = preg_split( '/\s+/', trim( (string) $classes ) );
		$classes = array_filter( array_map( 'sanitize_html_class', is_array( $classes ) ? $classes : array() ) );
		return implode( ' ', $classes );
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
}
