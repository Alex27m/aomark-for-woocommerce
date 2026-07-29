<?php
/**
 * Elementor product catalog widget.
 *
 * @package AomarkForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX-enhanced, progressively navigable product catalog.
 */
class Aomark_For_WooCommerce_Elementor_Product_Catalog extends \Elementor\Widget_Base {
	/**
	 * Whether this document already assigned its single URL/history owner.
	 *
	 * @var bool
	 */
	private static $history_owner_claimed = false;

	/**
	 * Widget identifier.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'aomark_wc_product_catalog';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Aomark Product Catalog', 'aomark-for-woocommerce' );
	}

	/**
	 * Elementor icon.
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
		return array( 'aomark-woocommerce' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'shop', 'catalog', 'products', 'filter', 'ajax', 'archive' );
	}

	/**
	 * Script handles.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'aomark-for-woocommerce-catalog' );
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
	 * Register the organized Content, Layout, and Style control groups.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->register_query_controls();
		$this->register_module_controls();
		$this->register_card_controls();
		$this->register_text_controls();
		$this->register_layout_controls();
		$this->register_container_styles();
		$this->register_filter_styles();
		$this->register_toolbar_styles();
		$this->register_state_styles();
		$this->register_card_styles();
		$this->register_image_badge_styles();
		$this->register_typography_styles();
		$this->register_action_styles();
		$this->register_pagination_styles();
		$this->register_drawer_styles();
	}

	/**
	 * Query controls.
	 *
	 * @return void
	 */
	private function register_query_controls() {
		$this->start_controls_section(
			'section_content_query',
			array(
				'label' => esc_html__( 'Content · Query', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'       => esc_html__( 'Filter taxonomy', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => $this->get_taxonomy_options(),
				'default'     => 'auto',
				'description' => esc_html__( 'Auto uses the current product category, tag, or global attribute archive. A manual base term can be entered below.', 'aomark-for-woocommerce' ),
			)
		);

		$this->add_control(
			'base_term_id',
			array(
				'label'       => esc_html__( 'Base term ID', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'step'        => 1,
				'description' => esc_html__( '0 shows the full shop. A term ID limits queries and filters to that branch.', 'aomark-for-woocommerce' ),
				'condition'   => array(
					'taxonomy!' => 'auto',
				),
			)
		);

		$this->add_control(
			'products_per_page',
			array(
				'label'   => esc_html__( 'Products per page', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 12,
				'min'     => 1,
				'max'     => 48,
				'step'    => 1,
			)
		);

		$this->add_control(
			'default_orderby',
			array(
				'label'   => esc_html__( 'Default sorting', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'menu_order',
				'options' => array(
					'menu_order' => esc_html__( 'WooCommerce default', 'aomark-for-woocommerce' ),
					'popularity' => esc_html__( 'Popularity', 'aomark-for-woocommerce' ),
					'rating'     => esc_html__( 'Average rating', 'aomark-for-woocommerce' ),
					'date'       => esc_html__( 'Latest', 'aomark-for-woocommerce' ),
					'price'      => esc_html__( 'Price: low to high', 'aomark-for-woocommerce' ),
					'price-desc' => esc_html__( 'Price: high to low', 'aomark-for-woocommerce' ),
					'title'      => esc_html__( 'Name: A to Z', 'aomark-for-woocommerce' ),
					'title-desc' => esc_html__( 'Name: Z to A', 'aomark-for-woocommerce' ),
				),
			)
		);

		$this->add_control(
			'hide_out_of_stock',
			array(
				'label'   => esc_html__( 'Out-of-stock products', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'inherit',
				'options' => array(
					'inherit' => esc_html__( 'Use WooCommerce setting', 'aomark-for-woocommerce' ),
					'yes'     => esc_html__( 'Always hide', 'aomark-for-woocommerce' ),
					'no'      => esc_html__( 'Show', 'aomark-for-woocommerce' ),
				),
			)
		);

		$this->add_control(
			'category_depth',
			array(
				'label'   => esc_html__( 'Category tree depth', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 5,
				'step'    => 1,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Feature/module controls.
	 *
	 * @return void
	 */
	private function register_module_controls() {
		$this->start_controls_section(
			'section_content_modules',
			array(
				'label' => esc_html__( 'Content · Modules', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_switch( 'show_archive_title', esc_html__( 'Archive title', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_control(
			'archive_title_tag',
			array(
				'label'     => esc_html__( 'Title HTML tag', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'h1',
				'options'   => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'div' => 'div',
				),
				'condition' => array( 'show_archive_title' => 'yes' ),
			)
		);
		$this->add_switch( 'show_search', esc_html__( 'Product search', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_search_button', esc_html__( 'Search button', 'aomark-for-woocommerce' ), 'yes', array( 'show_search' => 'yes' ) );
		$this->add_switch( 'show_categories', esc_html__( 'Taxonomy filters', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch(
			'show_category_count',
			esc_html__( 'Term product counts', 'aomark-for-woocommerce' ),
			'yes',
			array( 'show_categories' => 'yes' ),
			esc_html__( 'Uses WooCommerce catalog-visible cached counts. Counts are omitted when a custom stock rule or unsupported taxonomy would make them inaccurate.', 'aomark-for-woocommerce' )
		);
		$this->add_switch( 'show_result_count', esc_html__( 'Result count', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_sorting', esc_html__( 'Sorting', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_pagination', esc_html__( 'Pagination', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_control(
			'pagination_mid_size',
			array(
				'label'       => esc_html__( 'Pages around current', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 1,
				'min'         => 0,
				'max'         => 3,
				'step'        => 1,
				'description' => esc_html__( 'Numbered links shown on each side of the current page.', 'aomark-for-woocommerce' ),
				'condition'   => array( 'show_pagination' => 'yes' ),
			)
		);
		$this->add_control(
			'pagination_end_size',
			array(
				'label'       => esc_html__( 'Pages at each edge', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 1,
				'min'         => 1,
				'max'         => 3,
				'step'        => 1,
				'description' => esc_html__( 'Numbered links retained at both the first and last edge.', 'aomark-for-woocommerce' ),
				'condition'   => array( 'show_pagination' => 'yes' ),
			)
		);
		$this->add_switch( 'show_archive_description', esc_html__( 'Archive description', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_control(
			'archive_description_position',
			array(
				'label'     => esc_html__( 'Description position', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'after_products',
				'options'   => array(
					'before_products' => esc_html__( 'Before products', 'aomark-for-woocommerce' ),
					'after_products'  => esc_html__( 'After products', 'aomark-for-woocommerce' ),
				),
				'condition' => array( 'show_archive_description' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Product card content controls.
	 *
	 * @return void
	 */
	private function register_card_controls() {
		$this->start_controls_section(
			'section_content_card',
			array(
				'label' => esc_html__( 'Content · Product Card', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_switch( 'show_image', esc_html__( 'Image', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_sale_badge', esc_html__( 'Sale badge', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_taxonomy', esc_html__( 'Category / term', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_title', esc_html__( 'Product title', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_excerpt', esc_html__( 'Short description', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_control(
			'excerpt_words',
			array(
				'label'     => esc_html__( 'Description words', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'default'   => 18,
				'min'       => 0,
				'max'       => 80,
				'condition' => array( 'show_excerpt' => 'yes' ),
			)
		);
		$this->add_switch( 'show_price', esc_html__( 'Price', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_stock_status', esc_html__( 'Stock status', 'aomark-for-woocommerce' ), '' );
		$this->add_switch( 'show_add_to_cart', esc_html__( 'WooCommerce purchase action', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_switch( 'show_details_button', esc_html__( 'Product details action', 'aomark-for-woocommerce' ), 'yes' );
		$this->add_control(
			'product_link_target',
			array(
				'label'       => esc_html__( 'Product link target', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'same_window',
				'options'     => array(
					'same_window' => esc_html__( 'Same window', 'aomark-for-woocommerce' ),
					'new_window'  => esc_html__( 'New window', 'aomark-for-woocommerce' ),
				),
				'description' => esc_html__( 'Applies to product image, title, details, and native navigation actions. Direct add-to-cart stays in the current page.', 'aomark-for-woocommerce' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Interface text controls.
	 *
	 * @return void
	 */
	private function register_text_controls() {
		$this->start_controls_section(
			'section_content_text',
			array(
				'label' => esc_html__( 'Content · Labels', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'search_placeholder',
			array(
				'label'   => esc_html__( 'Search placeholder', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Search products', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'search_button_text',
			array(
				'label'   => esc_html__( 'Search button', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Search', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'categories_title',
			array(
				'label'   => esc_html__( 'Filter heading', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Categories', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'all_categories_label',
			array(
				'label'   => esc_html__( 'All terms label', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'All products', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'sorting_label',
			array(
				'label'   => esc_html__( 'Sorting label', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Sort by', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'pagination_previous_text',
			array(
				'label'     => esc_html__( 'Previous page label', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Previous', 'aomark-for-woocommerce' ),
				'condition' => array( 'show_pagination' => 'yes' ),
			)
		);
		$this->add_control(
			'pagination_next_text',
			array(
				'label'     => esc_html__( 'Next page label', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => esc_html__( 'Next', 'aomark-for-woocommerce' ),
				'condition' => array( 'show_pagination' => 'yes' ),
			)
		);
		$this->add_control(
			'filters_button_text',
			array(
				'label'   => esc_html__( 'Mobile filters button', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Filters', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'details_button_text',
			array(
				'label'   => esc_html__( 'Details button', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'View product', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'add_to_cart_text',
			array(
				'label'       => esc_html__( 'Simple product action', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Use WooCommerce label', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'options_button_text',
			array(
				'label'       => esc_html__( 'Options action', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Use WooCommerce label', 'aomark-for-woocommerce' ),
			)
		);
		$this->add_control(
			'empty_message',
			array(
				'label'   => esc_html__( 'No-results message', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'No products matched your filters.', 'aomark-for-woocommerce' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Responsive layout controls.
	 *
	 * @return void
	 */
	private function register_layout_controls() {
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => esc_html__( 'Layout · Responsive', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'sidebar_position',
			array(
				'label'   => esc_html__( 'Filter position', 'aomark-for-woocommerce' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'default' => 'left',
				'options' => array(
					'left'  => array(
						'title' => esc_html__( 'Left', 'aomark-for-woocommerce' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => esc_html__( 'Right', 'aomark-for-woocommerce' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'     => esc_html__( 'Grid columns', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'default'   => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'min'       => 1,
				'max'       => 6,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog' => '--aomark-wc-columns: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'sidebar_width',
			array(
				'label'      => esc_html__( 'Filter width', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 160, 'max' => 520 ),
					'%'   => array( 'min' => 15, 'max' => 50 ),
					'rem' => array( 'min' => 10, 'max' => 32 ),
				),
				'default'    => array( 'size' => 260, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog' => '--aomark-wc-sidebar-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'layout_gap',
			array(
				'label'      => esc_html__( 'Filter/content gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 96 ) ),
				'default'    => array( 'size' => 32, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog' => '--aomark-wc-layout-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => esc_html__( 'Card column gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 64 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog' => '--aomark-wc-column-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => esc_html__( 'Card row gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 96 ) ),
				'default'    => array( 'size' => 32, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog' => '--aomark-wc-row-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_ratio',
			array(
				'label'      => esc_html__( 'Image aspect ratio', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SELECT,
				'default'    => '1 / 1',
				'options'    => array(
					'1 / 1' => '1:1',
					'4 / 3' => '4:3',
					'3 / 4' => '3:4',
					'16 / 9' => '16:9',
					'auto'  => esc_html__( 'Original', 'aomark-for-woocommerce' ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-product-card__media' => 'aspect-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_alignment',
			array(
				'label'     => esc_html__( 'Card text alignment', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__body' => 'text-align: {{VALUE}};',
					'{{WRAPPER}} .aomark-wc-product-card__actions' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'toolbar_direction',
			array(
				'label'     => esc_html__( 'Toolbar direction', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'row',
				'mobile_default' => 'column',
				'options'   => array(
					'row'    => esc_html__( 'Row', 'aomark-for-woocommerce' ),
					'column' => esc_html__( 'Column', 'aomark-for-woocommerce' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__toolbar' => 'flex-direction: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'action_direction',
			array(
				'label'     => esc_html__( 'Card action direction', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'row',
				'options'   => array(
					'row'    => esc_html__( 'Row', 'aomark-for-woocommerce' ),
					'column' => esc_html__( 'Column', 'aomark-for-woocommerce' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__actions' => 'flex-direction: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'action_width',
			array(
				'label'     => esc_html__( 'Card action width', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'auto',
				'mobile_default' => '100%',
				'options'   => array(
					'auto' => esc_html__( 'Automatic', 'aomark-for-woocommerce' ),
					'100%' => esc_html__( 'Full width', 'aomark-for-woocommerce' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__actions a' => 'width: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'pagination_alignment',
			array(
				'label'     => esc_html__( 'Pagination alignment', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => array( 'title' => esc_html__( 'Left', 'aomark-for-woocommerce' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Center', 'aomark-for-woocommerce' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Right', 'aomark-for-woocommerce' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__pagination' => 'justify-content: {{VALUE}};',
				),
				'condition' => array( 'show_pagination' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'pagination_item_gap',
			array(
				'label'      => esc_html__( 'Pagination item gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 0, 'max' => 32 ),
					'rem' => array( 'min' => 0, 'max' => 2 ),
				),
				'default'    => array( 'size' => 6, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__pagination' => 'gap: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_pagination' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'pagination_top_spacing',
			array(
				'label'      => esc_html__( 'Pagination top spacing', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 0, 'max' => 128 ),
					'rem' => array( 'min' => 0, 'max' => 8 ),
				),
				'default'    => array( 'size' => 32, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__pagination' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_pagination' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'archive_description_width',
			array(
				'label'      => esc_html__( 'Description maximum width', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px', 'rem' ),
				'range'      => array(
					'%'   => array( 'min' => 20, 'max' => 100 ),
					'px'  => array( 'min' => 200, 'max' => 1600 ),
					'rem' => array( 'min' => 12, 'max' => 100 ),
				),
				'default'    => array( 'size' => 100, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__description' => 'max-width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_archive_description' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'archive_description_alignment',
			array(
				'label'     => esc_html__( 'Description text alignment', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'aomark-for-woocommerce' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__description' => 'text-align: {{VALUE}};',
				),
				'condition' => array( 'show_archive_description' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'archive_description_top_spacing',
			array(
				'label'      => esc_html__( 'Description top spacing', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 0, 'max' => 128 ),
					'rem' => array( 'min' => 0, 'max' => 8 ),
				),
				'default'    => array( 'size' => 32, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__description' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_archive_description' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'drawer_width',
			array(
				'label'      => esc_html__( 'Mobile drawer width', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 520 ),
					'vw' => array( 'min' => 50, 'max' => 100 ),
				),
				'default'    => array( 'size' => 360, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog.is-mobile .aomark-wc-catalog__filters' => 'max-width: min(88vw, {{SIZE}}{{UNIT}});',
				),
			)
		);

		$this->add_control(
			'mobile_breakpoint',
			array(
				'label'       => esc_html__( 'Filter drawer breakpoint', 'aomark-for-woocommerce' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 767,
				'min'         => 320,
				'max'         => 1200,
				'step'        => 1,
				'description' => esc_html__( 'JavaScript and drawer accessibility use this exact viewport breakpoint.', 'aomark-for-woocommerce' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Container/title style controls.
	 *
	 * @return void
	 */
	private function register_container_styles() {
		$this->start_controls_section(
			'section_style_container',
			array(
				'label' => esc_html__( 'Style · Catalog & Title', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'catalog_background',
			array(
				'label'     => esc_html__( 'Catalog background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'catalog_padding',
			array(
				'label'      => esc_html__( 'Catalog padding', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'archive_title_color',
			array(
				'label'     => esc_html__( 'Title color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__archive-title' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'archive_title_typography',
				'selector' => '{{WRAPPER}} .aomark-wc-catalog__archive-title',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Filter/search style controls.
	 *
	 * @return void
	 */
	private function register_filter_styles() {
		$this->start_controls_section(
			'section_style_filters',
			array(
				'label' => esc_html__( 'Style · Search & Filters', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'filter_background',
			array(
				'label'     => esc_html__( 'Filter background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__filters' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'filter_padding',
			array(
				'label'      => esc_html__( 'Filter padding', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__filters' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'filter_link_color',
			array(
				'label'     => esc_html__( 'Filter link color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__category-link' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'filter_active_color',
			array(
				'label'     => esc_html__( 'Active filter color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__category-link.is-current' => 'color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'input_border_color',
			array(
				'label'     => esc_html__( 'Input border color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__search-input' => 'border-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'input_radius',
			array(
				'label'      => esc_html__( 'Input radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__search-input' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Toolbar style controls.
	 *
	 * @return void
	 */
	private function register_toolbar_styles() {
		$this->start_controls_section(
			'section_style_toolbar',
			array(
				'label' => esc_html__( 'Style · Toolbar', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'toolbar_color',
			array(
				'label'     => esc_html__( 'Text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__toolbar' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'toolbar_gap',
			array(
				'label'      => esc_html__( 'Toolbar gap', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-catalog__toolbar' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'toolbar_typography',
				'selector' => '{{WRAPPER}} .aomark-wc-catalog__toolbar',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Loading, empty, error-feedback, and focus styles.
	 *
	 * @return void
	 */
	private function register_state_styles() {
		$this->start_controls_section(
			'section_style_states',
			array(
				'label' => esc_html__( 'Style · States & Focus', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'focus_color',
			array(
				'label'     => esc_html__( 'Focus indicator', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog' => '--aomark-wc-focus: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'loading_color',
			array(
				'label'     => esc_html__( 'Loading indicator', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog.is-loading .aomark-wc-catalog__content::before' => 'border-top-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'loading_opacity',
			array(
				'label'     => esc_html__( 'Loading content opacity', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.2,
				'max'       => 1,
				'step'      => 0.05,
				'default'   => 0.55,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog.is-loading .aomark-wc-catalog__results' => 'opacity: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'empty_color',
			array(
				'label'     => esc_html__( 'Empty-state text', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__empty' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'empty_background',
			array(
				'label'     => esc_html__( 'Empty-state background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__empty' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'error_color',
			array(
				'label'     => esc_html__( 'Error text', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__notice' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'error_background',
			array(
				'label'     => esc_html__( 'Error background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__notice' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Card surface and spacing styles.
	 *
	 * @return void
	 */
	private function register_card_styles() {
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => esc_html__( 'Style · Product Card', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'card_background',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .aomark-wc-product-card',
			)
		);
		$this->add_control(
			'card_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-product-card' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .aomark-wc-product-card',
			)
		);
		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => esc_html__( 'Content padding', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'default'    => array(
					'top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-product-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'image_fit',
			array(
				'label'     => esc_html__( 'Image fit', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => esc_html__( 'Cover', 'aomark-for-woocommerce' ),
					'contain' => esc_html__( 'Contain', 'aomark-for-woocommerce' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__image' => 'object-fit: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Image and badge style controls.
	 *
	 * @return void
	 */
	private function register_image_badge_styles() {
		$this->start_controls_section(
			'section_style_image_badge',
			array(
				'label' => esc_html__( 'Style · Image & Badge', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'image_background',
			array(
				'label'     => esc_html__( 'Image background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__media' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'badge_color',
			array(
				'label'     => esc_html__( 'Badge text', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__badge' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'badge_background',
			array(
				'label'     => esc_html__( 'Badge background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__badge' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'badge_radius',
			array(
				'label'      => esc_html__( 'Badge radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-product-card__badge' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .aomark-wc-product-card__badge',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Product typography/color controls.
	 *
	 * @return void
	 */
	private function register_typography_styles() {
		$this->start_controls_section(
			'section_style_typography',
			array(
				'label' => esc_html__( 'Style · Product Text', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		foreach (
			array(
				'product_title'    => array( esc_html__( 'Title', 'aomark-for-woocommerce' ), '.aomark-wc-product-card__title', '.aomark-wc-product-card__title a' ),
				'product_term'     => array( esc_html__( 'Term', 'aomark-for-woocommerce' ), '.aomark-wc-product-card__taxonomy', '.aomark-wc-product-card__taxonomy a' ),
				'product_excerpt'  => array( esc_html__( 'Description', 'aomark-for-woocommerce' ), '.aomark-wc-product-card__excerpt' ),
				'product_price'    => array( esc_html__( 'Price', 'aomark-for-woocommerce' ), '.aomark-wc-product-card__price' ),
			) as $name => $definition
		) {
			$this->add_control(
				$name . '_color',
				array(
					'label'     => $definition[0] . ' ' . esc_html__( 'color', 'aomark-for-woocommerce' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array(
						'{{WRAPPER}} ' . $definition[1] . ( isset( $definition[2] ) ? ', {{WRAPPER}} ' . $definition[2] : '' ) => 'color: {{VALUE}};',
					),
				)
			);
			$this->add_group_control(
				\Elementor\Group_Control_Typography::get_type(),
				array(
					'name'     => $name . '_typography',
					'selector' => '{{WRAPPER}} ' . $definition[1] . ( isset( $definition[2] ) ? ', {{WRAPPER}} ' . $definition[2] : '' ),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Product/search action styles.
	 *
	 * @return void
	 */
	private function register_action_styles() {
		$this->start_controls_section(
			'section_style_actions',
			array(
				'label' => esc_html__( 'Style · Buttons', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'button_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__actions a, {{WRAPPER}} .aomark-wc-catalog__search-button' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_background',
			array(
				'label'     => esc_html__( 'Background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__cart, {{WRAPPER}} .aomark-wc-catalog__search-button' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_background_hover',
			array(
				'label'     => esc_html__( 'Purchase hover background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__cart:hover, {{WRAPPER}} .aomark-wc-product-card__cart:focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'details_color',
			array(
				'label'     => esc_html__( 'Details color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__details' => 'color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_radius',
			array(
				'label'      => esc_html__( 'Radius', 'aomark-for-woocommerce' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .aomark-wc-product-card__actions a, {{WRAPPER}} .aomark-wc-catalog__search-button' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'disabled_opacity',
			array(
				'label'     => esc_html__( 'Disabled opacity', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.2,
				'max'       => 1,
				'step'      => 0.05,
				'default'   => 0.55,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-product-card__actions .disabled' => 'opacity: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Pagination/description styles.
	 *
	 * @return void
	 */
	private function register_pagination_styles() {
		$this->start_controls_section(
			'section_style_pagination',
			array(
				'label' => esc_html__( 'Style · Pagination & Description', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'pagination_color',
			array(
				'label'     => esc_html__( 'Pagination color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__page' => 'color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'pagination_active_background',
			array(
				'label'     => esc_html__( 'Current page background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__page.is-current' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'pagination_hover_background',
			array(
				'label'     => esc_html__( 'Pagination hover background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__page:hover, {{WRAPPER}} .aomark-wc-catalog__page:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'description_color',
			array(
				'label'     => esc_html__( 'Description color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__description' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'description_typography',
				'selector' => '{{WRAPPER}} .aomark-wc-catalog__description',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Mobile drawer/overlay controls.
	 *
	 * @return void
	 */
	private function register_drawer_styles() {
		$this->start_controls_section(
			'section_style_drawer',
			array(
				'label' => esc_html__( 'Style · Mobile Drawer', 'aomark-for-woocommerce' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'drawer_background',
			array(
				'label'     => esc_html__( 'Drawer background', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog.is-mobile .aomark-wc-catalog__filters' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => esc_html__( 'Overlay color', 'aomark-for-woocommerce' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aomark-wc-catalog__overlay' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'drawer_shadow',
				'selector' => '{{WRAPPER}} .aomark-wc-catalog.is-mobile .aomark-wc-catalog__filters',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Render initial, fully functional server HTML.
	 *
	 * @return void
	 */
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-warning">'
					. esc_html__( 'Activate WooCommerce to render this catalog.', 'aomark-for-woocommerce' )
					. '</div>';
			}
			return;
		}

		Aomark_For_WooCommerce_Plugin::enqueue_catalog_assets();

		$widget_settings = $this->get_settings_for_display();
		$settings        = Aomark_For_WooCommerce_Catalog::resolve_widget_settings( $widget_settings );
		if (
			$settings['show_add_to_cart']
			&& 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' )
			&& wp_script_is( 'wc-add-to-cart', 'registered' )
		) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}
		$history_enabled = $this->is_history_enabled( $settings );
		$url_state_enabled = $history_enabled || $this->is_archive_url_state_enabled();
		if ( ! $history_enabled ) {
			$settings['url_scope'] = sanitize_key( $this->get_id() );
			$settings              = Aomark_For_WooCommerce_Catalog::sanitize_settings( $settings );
		}
		$signed          = Aomark_For_WooCommerce_Catalog::create_signed_descriptor( $settings );
		$settings        = $signed['settings'];
		if ( ! $signed['valid'] ) {
			echo '<div class="aomark-wc-catalog__notice" role="alert">'
				. esc_html__( 'This product catalog is temporarily unavailable.', 'aomark-for-woocommerce' )
				. '</div>';
			return;
		}
		if ( $history_enabled ) {
			self::$history_owner_claimed = true;
			Aomark_For_WooCommerce_Catalog::register_document_title_owner( $settings );
		}
		$state           = Aomark_For_WooCommerce_Catalog::get_initial_state( $settings );
		$query           = Aomark_For_WooCommerce_Catalog::run_query( $settings, $state );
		$max_pages       = min( Aomark_For_WooCommerce_Catalog::MAX_PAGE, max( 1, (int) $query->max_num_pages ) );
		if ( $state['page'] > $max_pages ) {
			$state['page'] = $max_pages;
			$query         = Aomark_For_WooCommerce_Catalog::run_query( $settings, $state );
		}

		$instance_id = 'aomark-wc-catalog-' . sanitize_html_class( $this->get_id() ) . '-' . wp_unique_id();
		$filters_id  = $instance_id . '-filters';
		$results_id  = $instance_id . '-results';
		$sidebar_position = isset( $widget_settings['sidebar_position'] ) && 'right' === $widget_settings['sidebar_position'] ? 'right' : 'left';
		$tag = isset( $widget_settings['archive_title_tag'] ) && in_array( $widget_settings['archive_title_tag'], array( 'h1', 'h2', 'h3', 'div' ), true )
			? $widget_settings['archive_title_tag']
			: 'h1';
		$archive_title = Aomark_For_WooCommerce_Catalog::get_archive_title( $settings, $state );
		$description   = Aomark_For_WooCommerce_Catalog::get_archive_description_html( $settings, $state['term_id'] );
		$document_title = '' !== $state['search']
			? Aomark_For_WooCommerce_Catalog::get_document_title( $settings, $state )
			: '';

		echo '<section class="aomark-wc-catalog aomark-wc-catalog--sidebar-' . esc_attr( $sidebar_position ) . '"'
			. ' id="' . esc_attr( $instance_id ) . '"'
			. ' data-instance-id="' . esc_attr( $instance_id ) . '"'
			. ' data-descriptor="' . esc_attr( $signed['descriptor'] ) . '"'
			. ' data-signature="' . esc_attr( $signed['signature'] ) . '"'
			. ' data-state="' . esc_attr( wp_json_encode( $state ) ) . '"'
			. ' data-state-url="' . esc_url( Aomark_For_WooCommerce_Catalog::build_state_url( $settings, $state ) ) . '"'
			. ' data-document-title="' . esc_attr( $document_title ) . '"'
			. ' data-history-enabled="' . esc_attr( $history_enabled ? 'true' : 'false' ) . '"'
			. ' data-url-state-enabled="' . esc_attr( $url_state_enabled ? 'true' : 'false' ) . '"'
			. ' data-url-scope="' . esc_attr( $settings['url_scope'] ) . '"'
			. ' data-mobile-breakpoint="' . esc_attr( $settings['mobile_breakpoint'] ) . '">';

		echo '<p class="aomark-wc-catalog__status screen-reader-text" role="status" aria-live="polite" aria-atomic="true"></p>';
		echo '<p class="aomark-wc-catalog__notice" role="alert" hidden></p>';

		if ( self::setting_is_enabled( $widget_settings, 'show_archive_title', true ) && '' !== $archive_title ) {
			echo '<' . esc_attr( $tag ) . ' class="aomark-wc-catalog__archive-title">' . esc_html( $archive_title ) . '</' . esc_attr( $tag ) . '>';
		}

		echo Aomark_For_WooCommerce_Catalog::get_search_html( $settings, $state, $instance_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( $settings['show_categories'] ) {
			echo '<button type="button" class="aomark-wc-catalog__filters-toggle" aria-expanded="false" aria-controls="' . esc_attr( $filters_id ) . '">'
				. '<span aria-hidden="true">☰</span> ' . esc_html( $settings['filters_button_text'] ) . '</button>';
		}

		echo '<div class="aomark-wc-catalog__layout">';

		if ( $settings['show_categories'] ) {
			echo '<div class="aomark-wc-catalog__overlay" hidden></div>';
			echo '<aside class="aomark-wc-catalog__filters" id="' . esc_attr( $filters_id ) . '">';
			echo '<button type="button" class="aomark-wc-catalog__filters-close" aria-label="' . esc_attr__( 'Close product filters', 'aomark-for-woocommerce' ) . '">×</button>';
			echo '<div class="aomark-wc-catalog__categories-slot">';
			echo Aomark_For_WooCommerce_Catalog::get_categories_html( $settings, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div></aside>';
		}

		echo '<div class="aomark-wc-catalog__content">';
		echo '<div class="aomark-wc-catalog__toolbar">';
		echo '<div class="aomark-wc-catalog__result-count">';
		echo Aomark_For_WooCommerce_Catalog::get_result_count_html( $query, $settings, $state['page'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
		echo Aomark_For_WooCommerce_Catalog::get_sorting_html( $settings, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		if ( $settings['show_archive_description'] && 'before_products' === $settings['archive_description_position'] ) {
			echo '<div class="aomark-wc-catalog__description"' . ( '' === $description ? ' hidden' : '' ) . '>'
				. wp_kses_post( $description ) . '</div>';
		}

		echo '<h2 id="' . esc_attr( $results_id ) . '" class="aomark-wc-catalog__results-heading screen-reader-text" tabindex="-1">'
			. esc_html__( 'Product results', 'aomark-for-woocommerce' ) . '</h2>';
		echo '<div class="aomark-wc-catalog__results" aria-busy="false" aria-labelledby="' . esc_attr( $results_id ) . '">';
		echo Aomark_For_WooCommerce_Catalog::get_products_html( $query, $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
		echo '<div class="aomark-wc-catalog__pagination-slot">';
		echo Aomark_For_WooCommerce_Catalog::get_pagination_html( $query, $settings, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		if ( $settings['show_archive_description'] && 'after_products' === $settings['archive_description_position'] ) {
			echo '<div class="aomark-wc-catalog__description"' . ( '' === $description ? ' hidden' : '' ) . '>'
				. wp_kses_post( $description ) . '</div>';
		}

		echo '</div></div></section>';
	}

	/**
	 * Determine whether this render may own the browser history.
	 *
	 * Elementor edit/preview surfaces and ordinary embedded pages keep their own
	 * URLs. Only a real WooCommerce archive can reconstruct pushed catalog URLs
	 * after reload and therefore qualify for history ownership.
	 *
	 * @param array $settings Resolved catalog settings.
	 * @return bool
	 */
	private function is_history_enabled( $settings ) {
		if ( ! $this->is_archive_url_state_enabled() ) {
			return false;
		}

		if (
			self::$history_owner_claimed
			|| ! Aomark_For_WooCommerce_Catalog::represents_current_archive( $settings )
		) {
			return false;
		}

		return true;
	}

	/**
	 * Whether this is a public WooCommerce archive that may retain scoped state.
	 *
	 * @return bool
	 */
	private function is_archive_url_state_enabled() {
		if ( is_preview() ) {
			return false;
		}

		$elementor = \Elementor\Plugin::$instance;
		if (
			isset( $elementor->editor )
			&& method_exists( $elementor->editor, 'is_edit_mode' )
			&& $elementor->editor->is_edit_mode()
		) {
			return false;
		}

		if (
			isset( $elementor->preview )
			&& method_exists( $elementor->preview, 'is_preview_mode' )
			&& $elementor->preview->is_preview_mode()
		) {
			return false;
		}

		return ( function_exists( 'is_shop' ) && is_shop() )
			|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );
	}

	/**
	 * Add a uniform Elementor switch.
	 *
	 * @param string $name Control name.
	 * @param string $label Label.
	 * @param string $default Default.
	 * @param array  $condition Optional conditions.
	 * @param string $description Optional help text.
	 * @return void
	 */
	private function add_switch( $name, $label, $default = 'yes', $condition = array(), $description = '' ) {
		$control = array(
			'label'        => $label,
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => esc_html__( 'Show', 'aomark-for-woocommerce' ),
			'label_off'    => esc_html__( 'Hide', 'aomark-for-woocommerce' ),
			'return_value' => 'yes',
			'default'      => $default,
		);
		if ( '' !== $description ) {
			$control['description'] = $description;
		}
		if ( ! empty( $condition ) ) {
			$control['condition'] = $condition;
		}
		$this->add_control( $name, $control );
	}

	/**
	 * Dynamic product taxonomy choices without loading terms/products.
	 *
	 * @return array
	 */
	private function get_taxonomy_options() {
		$options = array(
			'auto'        => esc_html__( 'Auto-detect archive', 'aomark-for-woocommerce' ),
			'product_cat' => esc_html__( 'Product categories', 'aomark-for-woocommerce' ),
			'product_tag' => esc_html__( 'Product tags', 'aomark-for-woocommerce' ),
		);

		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
				if ( taxonomy_exists( $taxonomy ) ) {
					$options[ $taxonomy ] = sprintf(
						/* translators: %s: WooCommerce attribute label. */
						esc_html__( 'Attribute: %s', 'aomark-for-woocommerce' ),
						$attribute->attribute_label
					);
				}
			}
		}

		return $options;
	}

	/**
	 * Read a switch safely.
	 *
	 * @param array  $settings Settings.
	 * @param string $key Key.
	 * @param bool   $default Default.
	 * @return bool
	 */
	private static function setting_is_enabled( $settings, $key, $default = false ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			return $default;
		}
		return in_array( $settings[ $key ], array( 'yes', '1', 1, true ), true );
	}
}
