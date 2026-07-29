<?php
/**
 * Elementor widget: Veltom AJAX Product Archive.
 *
 * @package VeltomCatalogWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Veltom_Catalog_Widgets_Elementor_Product_Archive extends \Elementor\Widget_Base {
	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'veltom_ajax_product_archive';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Veltom AJAX Product Archive', 'veltom-catalog-widgets' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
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
		return array( 'veltom', 'catalog', 'woocommerce', 'products', 'archive', 'ajax' );
	}

	/**
	 * Script dependencies.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'veltom-catalog-widgets' );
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
			'query_section',
			array(
				'label' => esc_html__( 'Query', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'auto_detect_archive',
			array(
				'label'        => esc_html__( 'Auto detect current archive', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'veltom-catalog-widgets' ),
				'label_off'    => esc_html__( 'No', 'veltom-catalog-widgets' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'manual_category',
			array(
				'label'       => esc_html__( 'Manual category fallback', 'veltom-catalog-widgets' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'options'     => $this->get_product_category_options(),
				'label_block' => true,
				'multiple'    => false,
				'description' => esc_html__( 'Used when this widget is placed on a normal page or when auto-detect is disabled.', 'veltom-catalog-widgets' ),
			)
		);

		$this->add_control(
			'products_per_page',
			array(
				'label'   => esc_html__( 'Products per page', 'veltom-catalog-widgets' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 60,
				'step'    => 1,
				'default' => 12,
			)
		);

		$this->add_control(
			'default_sorting',
			array(
				'label'   => esc_html__( 'Default sorting', 'veltom-catalog-widgets' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'menu_order',
				'options' => array(
					'menu_order' => esc_html__( 'Default', 'veltom-catalog-widgets' ),
					'date_desc'  => esc_html__( 'Newest', 'veltom-catalog-widgets' ),
					'title_asc'  => esc_html__( 'Title A–Z', 'veltom-catalog-widgets' ),
					'title_desc' => esc_html__( 'Title Z–A', 'veltom-catalog-widgets' ),
					'price_asc'  => esc_html__( 'Price low to high', 'veltom-catalog-widgets' ),
					'price_desc' => esc_html__( 'Price high to low', 'veltom-catalog-widgets' ),
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'modules_section',
			array(
				'label' => esc_html__( 'Modules', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_search',
			array(
				'label'        => esc_html__( 'Show search', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'search_placeholder',
			array(
				'label'     => esc_html__( 'Search placeholder', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Pretražite proizvode', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_search' => 'yes' ),
			)
		);

		$this->add_control(
			'show_search_button',
			array(
				'label'        => esc_html__( 'Show search button', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'show_search' => 'yes' ),
			)
		);

		$this->add_control(
			'search_button_text',
			array(
				'label'     => esc_html__( 'Search button text', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Pretraži', 'veltom-catalog-widgets' ),
				'condition' => array(
					'show_search'        => 'yes',
					'show_search_button' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_categories',
			array(
				'label'        => esc_html__( 'Show categories', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'categories_title',
			array(
				'label'     => esc_html__( 'Categories title', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Kategorije', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_categories' => 'yes' ),
			)
		);

		$this->add_control(
			'all_categories_label',
			array(
				'label'     => esc_html__( 'All categories label', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Svi proizvodi', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_categories' => 'yes' ),
			)
		);

		$this->add_control(
			'show_result_count',
			array(
				'label'        => esc_html__( 'Show result count', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_sorting',
			array(
				'label'        => esc_html__( 'Show sorting', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'sorting_label',
			array(
				'label'     => esc_html__( 'Sorting label', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Sortiraj', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_sorting' => 'yes' ),
			)
		);

		$this->add_control(
			'show_pagination',
			array(
				'label'        => esc_html__( 'Show pagination', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);


		$this->add_control(
			'show_archive_description',
			array(
				'label'        => esc_html__( 'Show archive description', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Displays the current product category description inside this widget and updates it through AJAX.', 'veltom-catalog-widgets' ),
			)
		);

		$this->add_control(
			'external_description_selector',
			array(
				'label'       => esc_html__( 'External description selector', 'veltom-catalog-widgets' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '.veltom-archive-description',
				'description' => esc_html__( 'Optional. Add this CSS class to an existing Elementor text box if you want AJAX category changes to update that external description instead of using the internal block.', 'veltom-catalog-widgets' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'product_card_section',
			array(
				'label' => esc_html__( 'Product Card', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$card_switchers = array(
			'show_image'       => array( 'label' => esc_html__( 'Show image', 'veltom-catalog-widgets' ), 'default' => 'yes' ),
			'show_category'    => array( 'label' => esc_html__( 'Show category', 'veltom-catalog-widgets' ), 'default' => 'yes' ),
			'show_title'       => array( 'label' => esc_html__( 'Show title', 'veltom-catalog-widgets' ), 'default' => 'yes' ),
			'show_excerpt'     => array( 'label' => esc_html__( 'Show short description', 'veltom-catalog-widgets' ), 'default' => 'yes' ),
			'show_price'       => array( 'label' => esc_html__( 'Show price', 'veltom-catalog-widgets' ), 'default' => 'yes' ),
			'show_add_to_cart' => array( 'label' => esc_html__( 'Show cart button', 'veltom-catalog-widgets' ), 'default' => '' ),
		);

		foreach ( $card_switchers as $name => $data ) {
			$this->add_control(
				$name,
				array(
					'label'        => $data['label'],
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => $data['default'],
				)
			);
		}

		$this->add_control(
			'add_to_cart_text',
			array(
				'label'     => esc_html__( 'Cart icon label / tooltip', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Dodaj u korpu', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_add_to_cart' => 'yes' ),
			)
		);

		$this->add_control(
			'options_button_text',
			array(
				'label'     => esc_html__( 'Options tooltip text', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Izaberite opciju', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_add_to_cart' => 'yes' ),
			)
		);

		$this->add_control(
			'open_options_new_tab',
			array(
				'label'        => esc_html__( 'Open products with options in new tab', 'veltom-catalog-widgets' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_add_to_cart' => 'yes' ),
			)
		);

		$this->add_control(
			'added_to_cart_text',
			array(
				'label'     => esc_html__( 'Added state text', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Dodato!', 'veltom-catalog-widgets' ),
				'condition' => array( 'show_add_to_cart' => 'yes' ),
			)
		);


		$this->add_control(
			'excerpt_words',
			array(
				'label'     => esc_html__( 'Excerpt words', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 5,
				'max'       => 60,
				'default'   => 18,
				'condition' => array( 'show_excerpt' => 'yes' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => esc_html__( 'Details button text', 'veltom-catalog-widgets' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Detaljnije', 'veltom-catalog-widgets' ),
			)
		);

		$this->add_control(
			'empty_message',
			array(
				'label'   => esc_html__( 'Empty message', 'veltom-catalog-widgets' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Nema pronađenih proizvoda.', 'veltom-catalog-widgets' ),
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
			'layout_style_section',
			array(
				'label' => esc_html__( 'Layout', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'section_padding',
			array(
				'label'      => esc_html__( 'Section padding', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-catalog' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'sidebar_width',
			array(
				'label'      => esc_html__( 'Sidebar width', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 180, 'max' => 520 ),
					'%'  => array( 'min' => 15, 'max' => 45 ),
				),
				'default'    => array( 'unit' => '%', 'size' => 25 ),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-catalog__sidebar' => 'flex-basis: {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => esc_html__( 'Column gap', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 32 ),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-catalog__layout' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'grid_columns',
			array(
				'label'           => esc_html__( 'Product columns', 'veltom-catalog-widgets' ),
				'type'            => \Elementor\Controls_Manager::SELECT,
				'default'         => '3',
				'tablet_default'  => '2',
				'mobile_default'  => '1',
				'options'         => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
				),
				'selectors'       => array(
					'{{WRAPPER}} .veltom-catalog__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
			)
		);

		$this->add_responsive_control(
			'grid_gap',
			array(
				'label'      => esc_html__( 'Product grid gap', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 28 ),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-catalog__grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'search_style_section',
			array(
				'label' => esc_html__( 'Search', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'search_typography',
				'selector' => '{{WRAPPER}} .veltom-catalog__search-input, {{WRAPPER}} .veltom-catalog__search-button',
			)
		);

		$this->add_control(
			'search_input_color',
			array(
				'label'     => esc_html__( 'Input text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__search-input' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'search_input_background',
			array(
				'label'     => esc_html__( 'Input background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__search-input' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'search_input_border',
				'selector' => '{{WRAPPER}} .veltom-catalog__search-input',
			)
		);

		$this->add_responsive_control(
			'search_input_radius',
			array(
				'label'      => esc_html__( 'Input border radius', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog__search-input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'search_input_padding',
			array(
				'label'      => esc_html__( 'Input padding', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog__search-input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'search_button_background',
			array(
				'label'     => esc_html__( 'Button background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__search-button' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'search_button_color',
			array(
				'label'     => esc_html__( 'Button text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__search-button' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'categories_style_section',
			array(
				'label' => esc_html__( 'Categories', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'categories_typography',
				'selector' => '{{WRAPPER}} .veltom-catalog__category-button, {{WRAPPER}} .veltom-catalog__filter-title',
			)
		);

		$this->add_control(
			'category_color',
			array(
				'label'     => esc_html__( 'Text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .veltom-catalog__category-button, {{WRAPPER}} .veltom-catalog__category-name' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'category_hover_color',
			array(
				'label'     => esc_html__( 'Hover color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .veltom-catalog__category-button:hover, {{WRAPPER}} .veltom-catalog__category-button:hover .veltom-catalog__category-name' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'category_active_color',
			array(
				'label'     => esc_html__( 'Active color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .veltom-catalog__category-button.is-active, {{WRAPPER}} .veltom-catalog__category-button.is-active .veltom-catalog__category-name' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'category_background',
			array(
				'label'     => esc_html__( 'Background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-button' => 'background-color: {{VALUE}} !important;' ),
			)
		);

		$this->add_control(
			'category_hover_background',
			array(
				'label'     => esc_html__( 'Hover background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-button:hover' => 'background-color: {{VALUE}} !important;' ),
			)
		);

		$this->add_control(
			'category_active_background',
			array(
				'label'     => esc_html__( 'Active background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-button.is-active' => 'background-color: {{VALUE}} !important;' ),
			)
		);

		$this->add_responsive_control(
			'category_spacing',
			array(
				'label'     => esc_html__( 'Item spacing', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 32 ) ),
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-list' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'category_count_heading',
			array(
				'label'     => esc_html__( 'Category Count Circle', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'category_count_color',
			array(
				'label'     => esc_html__( 'Count text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'category_count_background',
			array(
				'label'     => esc_html__( 'Count background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-count' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'category_count_active_color',
			array(
				'label'     => esc_html__( 'Active count text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-button.is-active .veltom-catalog__category-count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'category_count_active_background',
			array(
				'label'     => esc_html__( 'Active count background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__category-button.is-active .veltom-catalog__category-count' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'category_count_size',
			array(
				'label'      => esc_html__( 'Count circle size', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 14, 'max' => 44 ) ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog__category-count' => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'toolbar_style_section',
			array(
				'label' => esc_html__( 'Toolbar', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'toolbar_typography',
				'selector' => '{{WRAPPER}} .veltom-catalog__result-count, {{WRAPPER}} .veltom-catalog__sorting',
			)
		);

		$this->add_control(
			'toolbar_color',
			array(
				'label'     => esc_html__( 'Text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__toolbar' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sorting_select_background',
			array(
				'label'     => esc_html__( 'Select background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__sorting-select' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'card_style_section',
			array(
				'label' => esc_html__( 'Product Card', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => esc_html__( 'Background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .veltom-catalog-card',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .veltom-catalog-card',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => esc_html__( 'Body padding', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_height',
			array(
				'label'      => esc_html__( 'Image height', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 100, 'max' => 520 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 220 ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card__media' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'category_typography',
				'label'    => esc_html__( 'Category typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__category',
			)
		);

		$this->add_control(
			'card_category_color',
			array(
				'label'     => esc_html__( 'Category color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__category' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Title typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__title, {{WRAPPER}} .veltom-catalog-card__title a',
			)
		);

		$this->add_control(
			'card_title_color',
			array(
				'label'     => esc_html__( 'Title color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__title a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'excerpt_typography',
				'label'    => esc_html__( 'Excerpt typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__excerpt',
			)
		);

		$this->add_control(
			'card_excerpt_color',
			array(
				'label'     => esc_html__( 'Excerpt color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__excerpt' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typography',
				'label'    => esc_html__( 'Price typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__price',
			)
		);

		$this->add_control(
			'card_price_color',
			array(
				'label'     => esc_html__( 'Price color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__price' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'details_button_heading',
			array(
				'label'     => esc_html__( 'Details Button', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'label'    => esc_html__( 'Details typography', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__button',
			)
		);

		$this->add_control(
			'button_background',
			array(
				'label'     => esc_html__( 'Details background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__button' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => esc_html__( 'Details text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__button' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_hover_background',
			array(
				'label'     => esc_html__( 'Details hover background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__button:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_hover_color',
			array(
				'label'     => esc_html__( 'Details hover text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__button:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'details_button_border',
				'label'    => esc_html__( 'Details border', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__button',
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => esc_html__( 'Details padding', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => esc_html__( 'Details border radius', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'cart_button_heading',
			array(
				'label'     => esc_html__( 'Cart Icon Button', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'cart_button_size',
			array(
				'label'      => esc_html__( 'Cart button size', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card__cart-button' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; min-width: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'cart_icon_size',
			array(
				'label'      => esc_html__( 'Cart icon size', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .veltom-catalog-card__cart-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .veltom-catalog-card__cart-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'cart_button_background',
			array(
				'label'     => esc_html__( 'Cart background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__cart-button' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cart_button_color',
			array(
				'label'     => esc_html__( 'Cart icon color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__cart-button' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cart_button_hover_background',
			array(
				'label'     => esc_html__( 'Cart hover background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__cart-button:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cart_button_hover_color',
			array(
				'label'     => esc_html__( 'Cart hover icon color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__cart-button:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cart_button_added_background',
			array(
				'label'     => esc_html__( 'Cart added background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog-card__cart-button.is-added' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'cart_button_border',
				'label'    => esc_html__( 'Cart border', 'veltom-catalog-widgets' ),
				'selector' => '{{WRAPPER}} .veltom-catalog-card__cart-button',
			)
		);

		$this->add_responsive_control(
			'cart_button_radius',
			array(
				'label'      => esc_html__( 'Cart border radius', 'veltom-catalog-widgets' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .veltom-catalog-card__cart-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'pagination_style_section',
			array(
				'label' => esc_html__( 'Pagination', 'veltom-catalog-widgets' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'pagination_typography',
				'selector' => '{{WRAPPER}} .veltom-catalog__pagination-button',
			)
		);

		$this->add_control(
			'pagination_color',
			array(
				'label'     => esc_html__( 'Text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__pagination-button' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'pagination_background',
			array(
				'label'     => esc_html__( 'Background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__pagination-button' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'pagination_active_color',
			array(
				'label'     => esc_html__( 'Active text color', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__pagination-button.is-active' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'pagination_active_background',
			array(
				'label'     => esc_html__( 'Active background', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__pagination-button.is-active' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'pagination_spacing',
			array(
				'label'     => esc_html__( 'Top spacing', 'veltom-catalog-widgets' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .veltom-catalog__pagination' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget output.
	 *
	 * @return void
	 */
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="veltom-catalog__notice">WooCommerce nije aktivan.</div>';
			return;
		}

		wp_enqueue_style( 'veltom-catalog-widgets' );
		wp_enqueue_script( 'veltom-catalog-widgets' );

		$settings = $this->get_settings_for_display();
		$base_category_id = $this->get_base_category_id( $settings );

		$functional_settings = array(
			'base_category_id'     => $base_category_id,
			'products_per_page'    => $settings['products_per_page'] ?? 12,
			'default_sorting'      => $settings['default_sorting'] ?? 'menu_order',
			'show_search'          => $settings['show_search'] ?? 'yes',
			'show_search_button'   => $settings['show_search_button'] ?? '',
			'show_categories'      => $settings['show_categories'] ?? 'yes',
			'show_result_count'    => $settings['show_result_count'] ?? 'yes',
			'show_sorting'         => $settings['show_sorting'] ?? 'yes',
			'show_pagination'      => $settings['show_pagination'] ?? 'yes',
			'show_archive_description' => $settings['show_archive_description'] ?? '',
			'external_description_selector' => $settings['external_description_selector'] ?? '',
			'show_image'           => $settings['show_image'] ?? 'yes',
			'show_category'        => $settings['show_category'] ?? 'yes',
			'show_title'           => $settings['show_title'] ?? 'yes',
			'show_excerpt'         => $settings['show_excerpt'] ?? 'yes',
			'show_price'           => $settings['show_price'] ?? 'yes',
			'show_add_to_cart'     => $settings['show_add_to_cart'] ?? '',
			'add_to_cart_text'     => $settings['add_to_cart_text'] ?? 'Dodaj u korpu',
			'options_button_text'  => $settings['options_button_text'] ?? 'Izaberite opciju',
			'added_to_cart_text'   => $settings['added_to_cart_text'] ?? 'Dodato!',
			'view_cart_text'       => $settings['view_cart_text'] ?? 'Pogledaj korpu',
			'open_options_new_tab' => $settings['open_options_new_tab'] ?? 'yes',
			'button_text'          => $settings['button_text'] ?? 'Detaljnije',
			'excerpt_words'        => $settings['excerpt_words'] ?? 18,
			'search_placeholder'   => $settings['search_placeholder'] ?? 'Pretražite proizvode',
			'search_button_text'   => $settings['search_button_text'] ?? 'Pretraži',
			'categories_title'     => $settings['categories_title'] ?? 'Kategorije',
			'all_categories_label' => $settings['all_categories_label'] ?? 'Svi proizvodi',
			'sorting_label'        => $settings['sorting_label'] ?? 'Sortiraj',
			'empty_message'        => $settings['empty_message'] ?? 'Nema pronađenih proizvoda.',
		);

		$functional_settings = Veltom_Catalog_Widgets_Ajax::sanitize_widget_settings( $functional_settings );
		$initial_category    = $base_category_id > 0 ? $base_category_id : 0;
		$initial_sorting     = Veltom_Catalog_Widgets_Ajax::sanitize_sorting( $functional_settings['default_sorting'] );

		if ( $functional_settings['show_add_to_cart'] ) {
			wp_enqueue_script( 'wc-add-to-cart' );
			wp_enqueue_script( 'wc-cart-fragments' );
		}

		$query = new WP_Query( Veltom_Catalog_Widgets_Ajax::build_query_args( $functional_settings, 1, '', $initial_category, $initial_sorting ) );

		$wrapper_id = 'veltom-catalog-' . $this->get_id();
		?>
		<section
			id="<?php echo esc_attr( $wrapper_id ); ?>"
			class="veltom-catalog"
			data-settings="<?php echo esc_attr( wp_json_encode( $functional_settings ) ); ?>"
			data-page="1"
			data-category="<?php echo esc_attr( $initial_category ); ?>"
			data-sorting="<?php echo esc_attr( $initial_sorting ); ?>"
		>
			<div class="veltom-catalog__layout">
				<?php if ( $functional_settings['show_search'] || $functional_settings['show_categories'] ) : ?>
					<aside class="veltom-catalog__sidebar">
						<?php echo Veltom_Catalog_Widgets_Ajax::get_search_html( $functional_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php if ( $functional_settings['show_categories'] ) : ?>
							<button class="veltom-catalog__mobile-filter-toggle" type="button" aria-expanded="false">
								<span class="veltom-catalog__mobile-filter-icon" aria-hidden="true">☰</span>
								<span><?php esc_html_e( 'Filteri', 'veltom-catalog-widgets' ); ?></span>
							</button>
							<div class="veltom-catalog__mobile-filter-overlay" aria-hidden="true"></div>
							<div class="veltom-catalog__filters" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Filteri proizvoda', 'veltom-catalog-widgets' ); ?>">
								<div class="veltom-catalog__filters-header">
									<span><?php esc_html_e( 'Filteri', 'veltom-catalog-widgets' ); ?></span>
									<button class="veltom-catalog__filters-close" type="button" aria-label="<?php esc_attr_e( 'Zatvori filtere', 'veltom-catalog-widgets' ); ?>">×</button>
								</div>
								<?php echo Veltom_Catalog_Widgets_Ajax::get_categories_html( $functional_settings, $initial_category ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endif; ?>
					</aside>
				<?php endif; ?>

				<div class="veltom-catalog__main">
					<?php if ( $functional_settings['show_result_count'] || $functional_settings['show_sorting'] ) : ?>
						<div class="veltom-catalog__toolbar">
							<div class="veltom-catalog__result-count" data-veltom-result-count>
								<?php echo Veltom_Catalog_Widgets_Ajax::get_result_count_html( $query, $functional_settings, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<?php echo Veltom_Catalog_Widgets_Ajax::get_sorting_html( $functional_settings, $initial_sorting ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>

					<div class="veltom-catalog__products" data-veltom-products>
						<?php echo Veltom_Catalog_Widgets_Ajax::get_products_html( $query, $functional_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>

					<div class="veltom-catalog__pagination-wrap" data-veltom-pagination>
						<?php echo Veltom_Catalog_Widgets_Ajax::get_pagination_html( 1, (int) $query->max_num_pages, $functional_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>

					<?php if ( $functional_settings['show_archive_description'] ) : ?>
						<div class="veltom-catalog__archive-description" data-veltom-archive-description>
							<?php echo Veltom_Catalog_Widgets_Ajax::get_archive_description_html( $initial_category, $functional_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
			<div class="veltom-catalog__loader" aria-hidden="true"><?php esc_html_e( 'Učitavanje proizvoda...', 'veltom-catalog-widgets' ); ?></div>
		</section>
		<?php

		wp_reset_postdata();
	}

	/**
	 * Get current archive or fallback category ID.
	 *
	 * @param array $settings Widget settings.
	 * @return int
	 */
	private function get_base_category_id( $settings ) {
		$auto_detect = isset( $settings['auto_detect_archive'] ) && 'yes' === $settings['auto_detect_archive'];

		if ( $auto_detect && is_tax( 'product_cat' ) ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				return absint( $term->term_id );
			}
		}

		if ( ! empty( $settings['manual_category'] ) ) {
			return absint( $settings['manual_category'] );
		}

		return 0;
	}

	/**
	 * Get product category options for Elementor SELECT2.
	 *
	 * @return array
	 */
	private function get_product_category_options() {
		$options = array( '' => esc_html__( 'None', 'veltom-catalog-widgets' ) );

		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return $options;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return $options;
		}

		foreach ( $terms as $term ) {
			$options[ $term->term_id ] = $term->name;
		}

		return $options;
	}
}
