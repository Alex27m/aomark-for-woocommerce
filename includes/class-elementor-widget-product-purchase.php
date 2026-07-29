<?php
/**
 * Elementor native product purchase widget.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders WooCommerce's own product-type purchase form in a scoped layout.
 */
class Aomark_For_WooCommerce_Elementor_Product_Purchase extends \Elementor\Widget_Base {
	/**
	 * Stock HTML suppression mode while WooCommerce renders a native form.
	 *
	 * @var string
	 */
	private static $stock_filter_mode = 'none';

	/**
	 * Parent product whose native duplicate stock line is suppressed.
	 *
	 * @var int
	 */
	private static $stock_filter_product_id = 0;

	/**
	 * Widget ID.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'aomark_wc_product_purchase';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Aomark Product Purchase', 'aomark-for-woocommerce' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-add-to-cart';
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
		return array( 'woocommerce', 'product', 'add to cart', 'variation', 'purchase', 'price' );
	}

	/**
	 * Styles.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'aomark-for-woocommerce' );
	}

	/**
	 * Scripts.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'aomark-for-woocommerce' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_product',
			array(
				'label' => esc_html__( 'Content · Product', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'product_source',
			array(
				'label'   => esc_html__( 'Product source', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => esc_html__( 'Current product', 'aomark-for-woocommerce' ),
					'manual'  => esc_html__( 'Product ID', 'aomark-for-woocommerce' ),
				),
			)
		);
		$this->add_control(
			'product_id',
			array(
				'label'       => esc_html__( 'Product ID', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 1,
				'step'        => 1,
				'description' => esc_html__( 'Use a published WooCommerce product. This avoids loading a large product list in the editor.', 'aomark-for-woocommerce' ),
				'condition'   => array( 'product_source' => 'manual' ),
			)
		);
		$this->add_switch( 'show_title', esc_html__( 'Title', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_control(
			'title_tag',
			array(
				'label'     => esc_html__( 'Title HTML tag', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'div' => 'div',
				),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);
		$this->add_switch( 'show_price', esc_html__( 'Price', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_excerpt', esc_html__( 'Short description', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_stock', esc_html__( 'Stock status', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_purchase_form', esc_html__( 'Native purchase form', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_meta', esc_html__( 'SKU and taxonomy meta', 'aomark-for-woocommerce' ), '' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_layout',
			array(
				'label' => esc_html__( 'Layout · Responsive', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_responsive_control(
			'alignment',
			array(
				'label'     => esc_html__( 'Text alignment', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase' => 'text-align: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'content_gap',
			array(
				'label'      => esc_html__( 'Content gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array( 'size' => 16, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase' => '--aomark-wc-purchase-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'form_gap',
			array(
				'label'      => esc_html__( 'Form control gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase' => '--aomark-wc-form-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => esc_html__( 'Maximum width', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'rem' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 1200 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_container',
			array(
				'label' => esc_html__( 'Style · Container', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'background',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'container_border',
				'selector' => '{{WRAPPER}} .aomark-wc-purchase',
			)
		);
		$this->add_control(
			'container_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'container_padding',
			array(
				'label'      => esc_html__( 'Padding', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => esc_html__( 'Style · Product Text', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		foreach (
			array(
				'title'   => array( esc_html__( 'Title', 'aomark-for-woocommerce' ), '.aomark-wc-purchase__title' ),
				'price'   => array( esc_html__( 'Price', 'aomark-for-woocommerce' ), '.aomark-wc-purchase__price' ),
				'excerpt' => array( esc_html__( 'Description', 'aomark-for-woocommerce' ), '.aomark-wc-purchase__excerpt' ),
				'stock'   => array( esc_html__( 'Stock status', 'aomark-for-woocommerce' ), '.aomark-wc-purchase__stock' ),
			) as $name => $definition
		) {
			$this->add_control(
				$name . '_color',
				array(
					'label'     => $definition[0] . ' ' . esc_html__( 'color', 'aomark-for-woocommerce' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array(
						'{{WRAPPER}} ' . $definition[1] => 'color: {{VALUE}};',
					),
				)
			);
			$this->add_group_control(
				\Elementor\Group_Control_Typography::get_type(),
				array(
					'name'     => $name . '_typography',
					'selector' => '{{WRAPPER}} ' . $definition[1],
				)
			);
		}
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_form',
			array(
				'label' => esc_html__( 'Style · Purchase Form', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'field_color',
			array(
				'label'     => esc_html__( 'Field text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase input, {{WRAPPER}} .aomark-wc-purchase select' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'field_border_color',
			array(
				'label'     => esc_html__( 'Field border color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase input, {{WRAPPER}} .aomark-wc-purchase select' => 'border-color: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'quantity_width',
			array(
				'label'      => esc_html__( 'Quantity width', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array( 'size' => 88, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase .quantity' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => esc_html__( 'Style · Purchase Button', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->start_controls_tabs( 'purchase_button_tabs' );
		$this->start_controls_tab( 'purchase_button_normal', array( 'label' => esc_html__( 'Normal', 'aomark-for-woocommerce' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => esc_html__( 'Text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_background',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'purchase_button_hover', array( 'label' => esc_html__( 'Hover / Focus', 'aomark-for-woocommerce' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => esc_html__( 'Text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button:hover, {{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_background_hover',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button:hover, {{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button',
			)
		);
		$this->add_control(
			'button_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button' => 'border-radius: {{SIZE}}{{UNIT}};',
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
					'{{WRAPPER}} .aomark-wc-purchase .single_add_to_cart_button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Render a published product with native WooCommerce templates.
	 *
	 * @return void
	 */
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$settings   = $this->get_settings_for_display();
		$product_id = $this->resolve_product_id( $settings );
		$product    = $product_id > 0 ? wc_get_product( $product_id ) : false;

		if ( ! $product || 'publish' !== get_post_status( $product_id ) || post_password_required( $product_id ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-info">'
					. esc_html__( 'Choose a published product ID, or use this widget in a single-product template.', 'aomark-for-woocommerce' )
					. '</div>';
			}
			return;
		}

		$show_purchase_form = self::enabled( $settings, 'show_purchase_form', true );
		$show_stock         = self::enabled( $settings, 'show_stock', true );
		Aomark_For_WooCommerce_Plugin::enqueue_assets();
		if ( $show_purchase_form && $product->is_type( 'variable' ) && wp_script_is( 'wc-add-to-cart-variation', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}

		$previous_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$previous_post    = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$product_post     = get_post( $product_id );
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce templates require this core global.
		$GLOBALS['post']    = $product_post;
		setup_postdata( $product_post );

		$title_tag = isset( $settings['title_tag'] ) && in_array( $settings['title_tag'], array( 'h1', 'h2', 'h3', 'div' ), true )
			? $settings['title_tag']
			: 'h2';

		try {
			echo '<section class="aomark-wc-purchase" data-product-id="' . esc_attr( $product_id ) . '">';

			if ( self::enabled( $settings, 'show_title', true ) ) {
				echo '<' . esc_attr( $title_tag ) . ' class="aomark-wc-purchase__title">'
					. esc_html( $product->get_name() ) . '</' . esc_attr( $title_tag ) . '>';
			}
			if ( self::enabled( $settings, 'show_price', true ) ) {
				echo '<div class="aomark-wc-purchase__price">';
				woocommerce_template_single_price();
				echo '</div>';
			}
			if ( self::enabled( $settings, 'show_excerpt', true ) ) {
				echo '<div class="aomark-wc-purchase__excerpt">';
				woocommerce_template_single_excerpt();
				echo '</div>';
			}
			if ( $show_stock ) {
				$stock_html = wc_get_stock_html( $product );
				if ( $stock_html ) {
					echo '<div class="aomark-wc-purchase__stock">' . wp_kses_post( $stock_html ) . '</div>';
				}
			}
			if ( $show_purchase_form ) {
				echo '<div class="aomark-wc-purchase__form">';
				self::render_native_purchase_form( $product, $show_stock );
				echo '</div>';
			}
			if ( self::enabled( $settings, 'show_meta', false ) ) {
				echo '<div class="aomark-wc-purchase__meta">';
				woocommerce_template_single_meta();
				echo '</div>';
			}
			echo '</section>';
		} finally {
			if ( $previous_post instanceof WP_Post ) {
				$GLOBALS['post'] = $previous_post;
				setup_postdata( $previous_post );
			} else {
				unset( $GLOBALS['post'] );
				wp_reset_postdata();
			}

			if ( null === $previous_product ) {
				unset( $GLOBALS['product'] );
			} else {
				$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restore the WooCommerce core global.
			}
		}
	}

	/**
	 * Render WooCommerce's product-type form without duplicating the parent stock
	 * line. When stock is enabled, child variation/grouped-product availability is
	 * preserved; when disabled, the control suppresses every native stock line.
	 *
	 * @param WC_Product $product Product being rendered.
	 * @param bool       $show_stock Whether stock availability is enabled.
	 * @return void
	 */
	private static function render_native_purchase_form( $product, $show_stock ) {
		$previous_mode       = self::$stock_filter_mode;
		$previous_product_id = self::$stock_filter_product_id;

		self::$stock_filter_mode       = $show_stock ? 'parent' : 'all';
		self::$stock_filter_product_id = absint( $product->get_id() );
		add_filter(
			'woocommerce_get_stock_html', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Temporarily scopes WooCommerce's native stock renderer.
			array( __CLASS__, 'filter_native_stock_html' ),
			100,
			2
		);

		try {
			woocommerce_template_single_add_to_cart();
		} finally {
			remove_filter(
				'woocommerce_get_stock_html', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Restore WooCommerce's native stock renderer.
				array( __CLASS__, 'filter_native_stock_html' ),
				100
			);
			self::$stock_filter_mode       = $previous_mode;
			self::$stock_filter_product_id = $previous_product_id;
		}
	}

	/**
	 * Filter native stock HTML only during this widget's synchronous form render.
	 *
	 * @param string     $html Stock HTML.
	 * @param WC_Product $product Product associated with the availability line.
	 * @return string
	 */
	public static function filter_native_stock_html( $html, $product ) {
		if ( 'all' === self::$stock_filter_mode ) {
			return '';
		}

		if (
			'parent' === self::$stock_filter_mode
			&& $product instanceof WC_Product
			&& absint( $product->get_id() ) === self::$stock_filter_product_id
		) {
			return '';
		}

		return $html;
	}

	/**
	 * Resolve current or manual product.
	 *
	 * @param array $settings Widget settings.
	 * @return int
	 */
	private function resolve_product_id( $settings ) {
		$source = isset( $settings['product_source'] ) && is_scalar( $settings['product_source'] )
			? sanitize_key( (string) $settings['product_source'] )
			: 'current';

		if ( 'manual' === $source ) {
			return isset( $settings['product_id'] ) ? absint( $settings['product_id'] ) : 0;
		}

		$current_id = get_the_ID();
		return 'product' === get_post_type( $current_id ) ? absint( $current_id ) : 0;
	}

	/**
	 * Switch control helper.
	 *
	 * @param string $name Name.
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
	 * Read switch value.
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
