<?php
/**
 * Elementor cart button widget.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme-neutral live cart link.
 */
class Aomark_For_WooCommerce_Elementor_Cart_Button extends \Elementor\Widget_Base {
	/**
	 * Widget ID.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'aomark_wc_cart_button';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Aomark Cart Button', 'aomark-for-woocommerce' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * Elementor category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'aomark-woocommerce' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'cart', 'basket', 'count', 'header' );
	}

	/**
	 * Script handles.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array();
	}

	/**
	 * Style handles.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'aomark-for-woocommerce' );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Content · Cart', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => esc_html__( 'Visible label', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Cart', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'aria_label',
			array(
				'label'       => esc_html__( 'Accessible label', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'View cart', 'aomark-for-woocommerce' ),
				'description' => esc_html__( 'Always names the link, including icon-only layouts.', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_switch( 'show_label', esc_html__( 'Show label', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_icon', esc_html__( 'Show icon', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_count', esc_html__( 'Show live item count', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'hide_empty', esc_html__( 'Hide count when empty', 'aomark-for-woocommerce' ), '' );

		$this->add_control(
			'destination',
			array(
				'label'   => esc_html__( 'Destination', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'cart',
				'options' => array(
					'cart'     => esc_html__( 'Cart page', 'aomark-for-woocommerce' ),
					'checkout' => esc_html__( 'Checkout page', 'aomark-for-woocommerce' ),
					'custom'   => esc_html__( 'Custom URL', 'aomark-for-woocommerce' ),
				),
			)
		);
		$this->add_control(
			'custom_url',
			array(
				'label'       => esc_html__( 'Custom URL', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'placeholder' => 'https://example.com/',
				'condition'   => array( 'destination' => 'custom' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_layout',
			array(
				'label' => esc_html__( 'Layout · Responsive', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'icon_position',
			array(
				'label'   => esc_html__( 'Icon position', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => esc_html__( 'Before label', 'aomark-for-woocommerce' ),
					'after'  => esc_html__( 'After label', 'aomark-for-woocommerce' ),
				),
			)
		);
		$this->add_responsive_control(
			'alignment',
			array(
				'label'     => esc_html__( 'Alignment', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start' => array( 'title' => esc_html__( 'Left', 'aomark-for-woocommerce' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Center', 'aomark-for-woocommerce' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Right', 'aomark-for-woocommerce' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-widget' => 'justify-content: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Content gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-cart-link' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'button_width',
			array(
				'label'      => esc_html__( 'Button width', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'rem' ),
				'range'      => array(
					'px' => array( 'min' => 40, 'max' => 600 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-cart-link' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => esc_html__( 'Style · Button', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->start_controls_tabs( 'button_style_tabs' );
		$this->start_controls_tab(
			'button_normal',
			array( 'label' => esc_html__( 'Normal', 'aomark-for-woocommerce' ) )
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-link' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'background_color',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-link' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab(
			'button_hover',
			array( 'label' => esc_html__( 'Hover / Focus', 'aomark-for-woocommerce' ) )
		);
		$this->add_control(
			'text_color_hover',
			array(
				'label'     => esc_html__( 'Text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-link:hover, {{WRAPPER}} .aomark-wc-cart-link:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'background_color_hover',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-link:hover, {{WRAPPER}} .aomark-wc-cart-link:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .aomark-wc-cart-link',
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .aomark-wc-cart-link',
			)
		);
		$this->add_control(
			'button_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-cart-link' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => esc_html__( 'Padding', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-cart-link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icon_count',
			array(
				'label' => esc_html__( 'Style · Icon & Count', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array( 'size' => 22, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-cart-link__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'count_color',
			array(
				'label'     => esc_html__( 'Count text', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-count' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'count_background',
			array(
				'label'     => esc_html__( 'Count background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-cart-count' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'count_size',
			array(
				'label'      => esc_html__( 'Count size', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array( 'size' => 22, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-cart-count' => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Render live cart link.
	 *
	 * @return void
	 */
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$settings   = $this->get_settings_for_display();
		$show_label = self::enabled( $settings, 'show_label', true );
		$show_icon  = self::enabled( $settings, 'show_icon', true );
		$show_count = self::enabled( $settings, 'show_count', true );
		$hide_empty = self::enabled( $settings, 'hide_empty', false );
		$label      = isset( $settings['label'] ) && is_scalar( $settings['label'] ) ? sanitize_text_field( (string) $settings['label'] ) : '';
		$aria_label = isset( $settings['aria_label'] ) && is_scalar( $settings['aria_label'] )
			? sanitize_text_field( (string) $settings['aria_label'] )
			: '';
		if ( '' === $aria_label ) {
			$aria_label = '' !== $label ? $label : __( 'View cart', 'aomark-for-woocommerce' );
		}

		$destination = $this->get_destination_attributes( $settings );
		Aomark_For_WooCommerce_Plugin::enqueue_cart_assets( $show_count );

		$instance_id = wp_unique_id( 'aomark-wc-cart-link-' );
		$label_id    = $instance_id . '-label';
		$count_id    = $instance_id . '-count';
		$labelled_by = $label_id;
		if ( $show_count ) {
			$labelled_by .= ' ' . $count_id;
		}

		echo '<div class="aomark-wc-cart-widget">';
		echo '<a class="aomark-wc-cart-link" href="' . esc_url( $destination['url'] ) . '" aria-labelledby="' . esc_attr( $labelled_by )
			. '" data-hide-empty="' . ( $hide_empty ? 'true' : 'false' ) . '"'
			. ( $destination['target'] ? ' target="_blank"' : '' )
			. ( $destination['rel'] ? ' rel="' . esc_attr( $destination['rel'] ) . '"' : '' ) . '>';
		echo '<span id="' . esc_attr( $label_id ) . '" class="screen-reader-text">' . esc_html( $aria_label ) . '</span>';

		$icon_position = isset( $settings['icon_position'] ) && 'after' === $settings['icon_position'] ? 'after' : 'before';
		if ( $show_icon && 'before' === $icon_position ) {
			echo Aomark_For_WooCommerce_Cart::get_cart_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $show_label && '' !== $label ) {
			echo '<span class="aomark-wc-cart-link__label" aria-hidden="true">' . esc_html( $label ) . '</span>';
		}
		if ( $show_icon && 'after' === $icon_position ) {
			echo Aomark_For_WooCommerce_Cart::get_cart_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $show_count ) {
			echo Aomark_For_WooCommerce_Cart::get_count_shell_html( $hide_empty, $count_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</a></div>';
	}

	/**
	 * Resolve safe cart destination.
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	private function get_destination_attributes( $settings ) {
		$destination = isset( $settings['destination'] ) && is_scalar( $settings['destination'] )
			? sanitize_key( (string) $settings['destination'] )
			: 'cart';

		if ( 'checkout' === $destination && function_exists( 'wc_get_checkout_url' ) ) {
			return array( 'url' => wc_get_checkout_url(), 'target' => false, 'rel' => '' );
		}

		if (
			'custom' === $destination
			&& isset( $settings['custom_url'] )
			&& is_array( $settings['custom_url'] )
			&& isset( $settings['custom_url']['url'] )
			&& is_scalar( $settings['custom_url']['url'] )
		) {
			$url = esc_url_raw( (string) $settings['custom_url']['url'] );
			if ( '' !== $url ) {
				$external = ! empty( $settings['custom_url']['is_external'] );
				$nofollow = ! empty( $settings['custom_url']['nofollow'] );
				$rel      = array();
				if ( $external ) {
					$rel[] = 'noopener';
					$rel[] = 'noreferrer';
				}
				if ( $nofollow ) {
					$rel[] = 'nofollow';
				}
				return array(
					'url'    => $url,
					'target' => $external,
					'rel'    => implode( ' ', $rel ),
				);
			}
		}

		return array(
			'url'    => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ),
			'target' => false,
			'rel'    => '',
		);
	}

	/**
	 * Switch helper.
	 *
	 * @param string $name Control.
	 * @param string $label Label.
	 * @param string $default Default.
	 * @return void
	 */
	private function add_switch( $name, $label, $default = 'yes' ) {
		$this->add_control(
			$name,
			array(
				'label'        => $label,
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'aomark-for-woocommerce' ),
				'label_off'    => esc_html__( 'Hide', 'aomark-for-woocommerce' ),
				'return_value' => 'yes',
				'default'      => $default,
			)
		);
	}

	/**
	 * Read switch.
	 *
	 * @param array  $settings Settings.
	 * @param string $key Key.
	 * @param bool   $default Default.
	 * @return bool
	 */
	private static function enabled( $settings, $key, $default ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			return $default;
		}
		return in_array( $settings[ $key ], array( 'yes', '1', 1, true ), true );
	}
}
