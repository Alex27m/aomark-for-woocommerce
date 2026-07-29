<?php
/**
 * Elementor widget: Veltom Cart Button.
 *
 * @package VeltomCatalogWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Veltom_Catalog_Widgets_Elementor_Cart_Button extends \Elementor\Widget_Base {
	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'veltom_cart_button';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Veltom Cart Button', 'veltom-catalog-widgets' );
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
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	/**
	 * Widget keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'veltom', 'cart', 'korpa', 'woocommerce', 'button' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'veltom-catalog-widgets' );
	}

	/**
	 * Register Elementor controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	/**
	 * Register content controls.
	 *
	 * @return void
	 */
	private function register_content_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Content', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => esc_html__( 'Button text', 'veltom-catalog-widgets' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Vaša Korpa', 'veltom-catalog-widgets' ),
				'placeholder' => esc_html__( 'Vaša Korpa', 'veltom-catalog-widgets' ),
			)
		);

		$this->add_control(
			'show_text',
			array(
				'label'        => esc_html__( 'Show text', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'veltom-catalog-widgets' ),
				'label_off'    => esc_html__( 'No', 'veltom-catalog-widgets' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'selected_icon',
			array(
				'label'   => esc_html__( 'Icon', 'veltom-catalog-widgets' ),
				'type'    => \Elementor\Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-shopping-cart',
					'library' => 'fa-solid',
				),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => esc_html__( 'Icon position', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'left'  => esc_html__( 'Left', 'veltom-catalog-widgets' ),
					'right' => esc_html__( 'Right', 'veltom-catalog-widgets' ),
				),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => esc_html__( 'Show cart count bubble', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'veltom-catalog-widgets' ),
				'label_off'    => esc_html__( 'No', 'veltom-catalog-widgets' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'hide_empty_count',
			array(
				'label'        => esc_html__( 'Hide count when empty', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'veltom-catalog-widgets' ),
				'label_off'    => esc_html__( 'No', 'veltom-catalog-widgets' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => esc_html__( 'Aria label', 'veltom-catalog-widgets' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Otvori korpu', 'veltom-catalog-widgets' ),
				'placeholder' => esc_html__( 'Otvori korpu', 'veltom-catalog-widgets' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Register style controls.
	 *
	 * @return void
	 */
	private function register_style_controls() {
		$this->start_controls_section(
			'button_style_section',
			array(
				'label' => esc_html__( 'Button', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => esc_html__( 'Alignment', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => esc_html__( 'Left', 'veltom-catalog-widgets' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'veltom-catalog-widgets' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'Right', 'veltom-catalog-widgets' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'flex-start',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-button-widget' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'label'    => esc_html__( 'Typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-cart-button-widget__link',
			)
		);

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab(
			'button_normal_tab',
			array( 'label' => esc_html__( 'Normal', 'veltom-catalog-widgets' ) )
		);

		$this->add_control(
			'button_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_background_color',
			array(
				'label'     => esc_html__( 'Background color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#6a9f18',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_hover_tab',
			array( 'label' => esc_html__( 'Hover', 'veltom-catalog-widgets' ) )
		);

		$this->add_control(
			'button_hover_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link:hover, {{WRAPPER}} .veltom-cart-button-widget__link:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_hover_background_color',
			array(
				'label'     => esc_html__( 'Background color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#5b8914',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link:hover, {{WRAPPER}} .veltom-cart-button-widget__link:focus' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'label'    => esc_html__( 'Border', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-cart-button-widget__link',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_box_shadow',
				'label'    => esc_html__( 'Box shadow', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-cart-button-widget__link',
			)
		);

		$this->add_responsive_control(
			'button_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'default'    => array(
					'top'      => 0,
					'right'    => 0,
					'bottom'   => 0,
					'left'     => 0,
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => esc_html__( 'Padding', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'default'    => array(
					'top'      => 12,
					'right'    => 18,
					'bottom'   => 12,
					'left'     => 18,
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_gap',
			array(
				'label'      => esc_html__( 'Text/icon gap', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-button-widget__link' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'icon_style_section',
			array(
				'label' => esc_html__( 'Icon', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 60,
					),
				),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-button-widget__icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .veltom-cart-button-widget__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Icon color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-button-widget__icon' => 'color: {{VALUE}};',
					'{{WRAPPER}} .veltom-cart-button-widget__icon svg' => 'fill: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'bubble_style_section',
			array(
				'label'     => esc_html__( 'Count Bubble', 'veltom-catalog-widgets' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'bubble_typography',
				'label'    => esc_html__( 'Typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-cart-count',
			)
		);

		$this->add_control(
			'bubble_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-count' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'bubble_background_color',
			array(
				'label'     => esc_html__( 'Background color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#6a9f18',
				'selectors' => array(
					'{{WRAPPER}} .veltom-cart-count' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'bubble_size',
			array(
				'label'      => esc_html__( 'Size', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => 18,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-count' => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; line-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'bubble_offset_x',
			array(
				'label'      => esc_html__( 'Horizontal offset', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => -40,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => -8,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-count' => 'right: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'bubble_offset_y',
			array(
				'label'      => esc_html__( 'Vertical offset', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => -40,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => -8,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-cart-count' => 'top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/korpa/' );
		$count    = $this->get_cart_count();

		$show_text  = 'yes' === ( $settings['show_text'] ?? 'yes' );
		$show_count = 'yes' === ( $settings['show_count'] ?? 'yes' );
		$hide_empty = 'yes' === ( $settings['hide_empty_count'] ?? 'yes' );
		$text       = isset( $settings['button_text'] ) ? sanitize_text_field( $settings['button_text'] ) : esc_html__( 'Vaša Korpa', 'veltom-catalog-widgets' );
		$aria_label = isset( $settings['aria_label'] ) ? sanitize_text_field( $settings['aria_label'] ) : esc_html__( 'Otvori korpu', 'veltom-catalog-widgets' );
		$icon_pos   = isset( $settings['icon_position'] ) ? sanitize_key( $settings['icon_position'] ) : 'right';

		$link_classes = array( 'veltom-cart-button-widget__link' );
		if ( ! $show_text ) {
			$link_classes[] = 'is-icon-only';
		}
		if ( 'left' === $icon_pos ) {
			$link_classes[] = 'has-icon-left';
		} else {
			$link_classes[] = 'has-icon-right';
		}

		echo '<div class="veltom-cart-button-widget">';
		echo '<a class="' . esc_attr( implode( ' ', $link_classes ) ) . '" href="' . esc_url( $cart_url ) . '" aria-label="' . esc_attr( $aria_label ) . '">';

		if ( 'left' === $icon_pos ) {
			$this->render_icon( $settings );
		}

		if ( $show_text && '' !== $text ) {
			echo '<span class="veltom-cart-button-widget__text">' . esc_html( $text ) . '</span>';
		}

		if ( 'left' !== $icon_pos ) {
			$this->render_icon( $settings );
		}

		if ( $show_count ) {
			echo $this->get_count_html( $count, $hide_empty ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</a>';
		echo '</div>';
	}

	/**
	 * Render selected icon.
	 *
	 * @param array $settings Elementor settings.
	 * @return void
	 */
	private function render_icon( $settings ) {
		$icon = $settings['selected_icon'] ?? array();

		echo '<span class="veltom-cart-button-widget__icon" aria-hidden="true">';
		if ( ! empty( $icon['value'] ) ) {
			\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		} else {
			echo '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M7 18c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2Zm10 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2ZM7.2 14.8h8.9c.8 0 1.5-.4 1.9-1.1L21.5 7c.2-.4.2-.8 0-1.2-.2-.4-.6-.6-1-.6H6.4L5.8 2.7C5.7 2.3 5.3 2 4.9 2H2v2h2.1l2.8 11.3c.1.5.5.8 1 .8H19v-2H8.7l-.4-1.3Z"/></svg>';
		}
		echo '</span>';
	}

	/**
	 * Build count bubble HTML.
	 *
	 * @param int  $count Cart count.
	 * @param bool $hide_empty Hide visually when count is zero.
	 * @return string
	 */
	private function get_count_html( $count, $hide_empty ) {
		$classes = array( 'veltom-cart-count' );
		if ( $hide_empty && $count < 1 ) {
			$classes[] = 'is-empty';
		}

		return sprintf(
			'<span class="%1$s" data-cart-count="%2$d" aria-live="polite" aria-label="%3$s">%2$d</span>',
			esc_attr( implode( ' ', $classes ) ),
			absint( $count ),
			esc_attr( sprintf( _n( '%d proizvod u korpi', '%d proizvoda u korpi', $count, 'veltom-catalog-widgets' ), $count ) )
		);
	}

	/**
	 * Get current WooCommerce cart count.
	 *
	 * @return int
	 */
	private function get_cart_count() {
		if ( ! function_exists( 'WC' ) ) {
			return 0;
		}

		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) && ! is_admin() ) {
			wc_load_cart();
		}

		return WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	}
}
