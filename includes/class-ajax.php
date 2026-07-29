<?php
/**
 * AJAX and rendering helpers for Veltom catalog widget.
 *
 * @package VeltomCatalogWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Veltom_Catalog_Widgets_Ajax {
	/**
	 * Register AJAX hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_veltom_catalog_filter', array( __CLASS__, 'handle_filter' ) );
		add_action( 'wp_ajax_nopriv_veltom_catalog_filter', array( __CLASS__, 'handle_filter' ) );
		add_action( 'wp_ajax_veltom_catalog_add_to_cart', array( __CLASS__, 'handle_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_veltom_catalog_add_to_cart', array( __CLASS__, 'handle_add_to_cart' ) );
	}

	/**
	 * Handle catalog AJAX filtering.
	 *
	 * @return void
	 */
	public static function handle_filter() {
		check_ajax_referer( 'veltom_catalog_nonce', 'nonce' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'WooCommerce nije aktivan.', 'veltom-catalog-widgets' ),
				),
				400
			);
		}

		$page     = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
		$category = isset( $_POST['category'] ) ? absint( $_POST['category'] ) : 0;
		$search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$sorting  = isset( $_POST['sorting'] ) ? sanitize_key( wp_unslash( $_POST['sorting'] ) ) : 'menu_order';

		$settings_raw = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '{}';
		$settings_arr = json_decode( $settings_raw, true );
		if ( ! is_array( $settings_arr ) ) {
			$settings_arr = array();
		}

		$settings = self::sanitize_widget_settings( $settings_arr );
		$query    = new WP_Query( self::build_query_args( $settings, $page, $search, $category, $sorting ) );

		$products_html     = self::get_products_html( $query, $settings );
		$result_count_html = self::get_result_count_html( $query, $settings, $page );
		$pagination_html   = self::get_pagination_html( $page, (int) $query->max_num_pages, $settings );
		$description_html  = self::get_archive_description_html( $category, $settings );

		wp_reset_postdata();

		wp_send_json_success(
			array(
				'products_html'      => $products_html,
				'result_count_html'  => $result_count_html,
				'pagination_html'    => $pagination_html,
				'archive_description_html' => $description_html,
				'current_page'       => $page,
				'max_pages'          => (int) $query->max_num_pages,
				'found_posts'        => (int) $query->found_posts,
			)
		);
	}

	/**
	 * Handle AJAX add to cart for simple products rendered in the catalog.
	 * Products with options should be opened on their product page instead.
	 *
	 * @return void
	 */
	public static function handle_add_to_cart() {
		check_ajax_referer( 'veltom_catalog_nonce', 'nonce' );

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'WooCommerce nije aktivan.', 'veltom-catalog-widgets' ),
				),
				400
			);
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity   = isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 1;
		$quantity   = max( 1, $quantity );
		$product    = $product_id > 0 ? wc_get_product( $product_id ) : false;

		if ( ! $product ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'Proizvod nije pronađen.', 'veltom-catalog-widgets' ),
				),
				404
			);
		}

		$product_url = get_permalink( $product_id );

		if ( ! $product->is_type( 'simple' ) ) {
			wp_send_json_error(
				array(
					'message'     => esc_html__( 'Ovaj proizvod ima opcije. Otvorite stranicu proizvoda.', 'veltom-catalog-widgets' ),
					'product_url' => $product_url,
					'open_product' => true,
				),
				400
			);
		}

		if ( ! $product->is_purchasable() ) {
			wp_send_json_error(
				array(
					'message'     => esc_html__( 'Proizvod trenutno nije dostupan za kupovinu.', 'veltom-catalog-widgets' ),
					'product_url' => $product_url,
				),
				400
			);
		}

		if ( ! $product->is_in_stock() ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'Proizvod trenutno nije na stanju.', 'veltom-catalog-widgets' ),
				),
				400
			);
		}

		$passed_validation = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity );

		if ( $passed_validation && WC()->cart && false !== WC()->cart->add_to_cart( $product_id, $quantity ) ) {
			do_action( 'woocommerce_ajax_added_to_cart', $product_id );

			wp_send_json_success(
				array(
					'message'   => sprintf(
						/* translators: %s: product name */
						esc_html__( 'Proizvod „%s” je dodat u korpu.', 'veltom-catalog-widgets' ),
						$product->get_name()
					),
					'fragments' => self::get_cart_fragments(),
					'cart_hash' => WC()->cart->get_cart_hash(),
					'cart_url'  => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
				)
			);
		}

		wp_send_json_error(
			array(
				'message'     => esc_html__( 'Proizvod nije dodat u korpu. Pokušajte ponovo.', 'veltom-catalog-widgets' ),
				'product_url' => $product_url,
			),
			400
		);
	}

	/**
	 * Get refreshed WooCommerce cart fragments.
	 *
	 * @return array
	 */
	private static function get_cart_fragments() {
		if ( ! function_exists( 'woocommerce_mini_cart' ) || ! WC()->cart ) {
			return array();
		}

		ob_start();
		woocommerce_mini_cart();
		$mini_cart = ob_get_clean();

		return apply_filters(
			'woocommerce_add_to_cart_fragments',
			array(
				'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
			)
		);
	}

	/**
	 * Default functional settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'base_category_id'       => 0,
			'products_per_page'      => 12,
			'default_sorting'        => 'menu_order',
			'show_search'            => true,
			'show_search_button'     => false,
			'show_categories'        => true,
			'show_result_count'      => true,
			'show_sorting'           => true,
			'show_pagination'        => true,
			'show_archive_description' => false,
			'external_description_selector' => '',
			'show_image'             => true,
			'show_category'          => true,
			'show_title'             => true,
			'show_excerpt'           => true,
			'show_price'             => true,
			'show_add_to_cart'       => false,
			'add_to_cart_text'       => 'Dodaj u korpu',
			'options_button_text'    => 'Izaberite opciju',
			'added_to_cart_text'     => 'Dodato!',
			'view_cart_text'         => 'Pogledaj korpu',
			'open_options_new_tab'   => true,
			'button_text'            => 'Detaljnije',
			'excerpt_words'          => 18,
			'search_placeholder'     => 'Pretražite proizvode',
			'search_button_text'     => 'Pretraži',
			'categories_title'       => 'Kategorije',
			'all_categories_label'   => 'Svi proizvodi',
			'sorting_label'          => 'Sortiraj',
			'empty_message'          => 'Nema pronađenih proizvoda.',
		);
	}

	/**
	 * Sanitize functional widget settings.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	public static function sanitize_widget_settings( $settings ) {
		$defaults = self::default_settings();
		$settings = wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );

		$boolean_keys = array(
			'show_search',
			'show_search_button',
			'show_categories',
			'show_result_count',
			'show_sorting',
			'show_pagination',
			'show_archive_description',
			'show_image',
			'show_category',
			'show_title',
			'show_excerpt',
			'show_price',
			'show_add_to_cart',
			'open_options_new_tab',
		);

		foreach ( $boolean_keys as $key ) {
			$settings[ $key ] = self::to_bool( $settings[ $key ] );
		}

		$settings['base_category_id']  = absint( $settings['base_category_id'] );
		$settings['products_per_page'] = max( 1, min( 60, absint( $settings['products_per_page'] ) ) );
		$settings['excerpt_words']     = max( 5, min( 60, absint( $settings['excerpt_words'] ) ) );
		$settings['default_sorting']   = self::sanitize_sorting( $settings['default_sorting'] );

		$text_keys = array(
			'button_text',
			'add_to_cart_text',
			'options_button_text',
			'added_to_cart_text',
			'view_cart_text',
			'search_placeholder',
			'search_button_text',
			'categories_title',
			'all_categories_label',
			'sorting_label',
			'empty_message',
			'external_description_selector',
		);

		foreach ( $text_keys as $key ) {
			$settings[ $key ] = sanitize_text_field( $settings[ $key ] );
		}

		return $settings;
	}

	/**
	 * Convert Elementor switcher values to bool.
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
	 * Sanitize sorting value.
	 *
	 * @param string $sorting Sorting value.
	 * @return string
	 */
	public static function sanitize_sorting( $sorting ) {
		$sorting = sanitize_key( $sorting );
		$allowed = array( 'menu_order', 'date_desc', 'title_asc', 'title_desc', 'price_asc', 'price_desc' );

		return in_array( $sorting, $allowed, true ) ? $sorting : 'menu_order';
	}

	/**
	 * Build WP_Query args for catalog products.
	 *
	 * @param array  $settings Functional widget settings.
	 * @param int    $page Current page.
	 * @param string $search Search term.
	 * @param int    $category Selected category ID.
	 * @param string $sorting Sorting mode.
	 * @return array
	 */
	public static function build_query_args( $settings, $page = 1, $search = '', $category = 0, $sorting = 'menu_order' ) {
		$settings = self::sanitize_widget_settings( $settings );
		$page     = max( 1, absint( $page ) );
		$category = absint( $category );
		$sorting  = self::sanitize_sorting( $sorting ? $sorting : $settings['default_sorting'] );

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $settings['products_per_page'],
			'paged'               => $page,
			'ignore_sticky_posts' => true,
			'tax_query'           => array(),
		);

		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$visibility_terms = function_exists( 'wc_get_product_visibility_term_ids' ) ? wc_get_product_visibility_term_ids() : array();
		if ( ! empty( $visibility_terms['exclude-from-catalog'] ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( absint( $visibility_terms['exclude-from-catalog'] ) ),
				'operator' => 'NOT IN',
			);
		}

		$query_category = $category > 0 ? $category : absint( $settings['base_category_id'] );
		if ( $query_category > 0 ) {
			$args['tax_query'][] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => array( $query_category ),
				'include_children' => true,
			);
		}

		if ( count( $args['tax_query'] ) > 1 ) {
			$args['tax_query']['relation'] = 'AND';
		}

		switch ( $sorting ) {
			case 'date_desc':
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;

			case 'title_asc':
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;

			case 'title_desc':
				$args['orderby'] = 'title';
				$args['order']   = 'DESC';
				break;

			case 'price_asc':
				$args['meta_key'] = '_price';
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'ASC';
				break;

			case 'price_desc':
				$args['meta_key'] = '_price';
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				break;

			case 'menu_order':
			default:
				$args['orderby'] = array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				);
				$args['order'] = 'ASC';
				break;
		}

		return apply_filters( 'veltom_catalog_widgets_query_args', $args, $settings, $page, $search, $category, $sorting );
	}

	/**
	 * Render products HTML and return it.
	 *
	 * @param WP_Query $query Product query.
	 * @param array    $settings Functional widget settings.
	 * @return string
	 */
	public static function get_products_html( $query, $settings ) {
		$settings = self::sanitize_widget_settings( $settings );

		ob_start();

		if ( $query->have_posts() ) {
			echo '<div class="veltom-catalog__grid">';

			while ( $query->have_posts() ) {
				$query->the_post();
				self::render_product_card( get_the_ID(), $settings );
			}

			echo '</div>';
		} else {
			echo '<div class="veltom-catalog__empty">' . esc_html( $settings['empty_message'] ) . '</div>';
		}

		return ob_get_clean();
	}

	/**
	 * Render single product card.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $settings Functional widget settings.
	 * @return void
	 */
	public static function render_product_card( $product_id, $settings ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : false;
		if ( ! $product ) {
			return;
		}

		$GLOBALS['product'] = $product;

		$permalink = get_permalink( $product_id );
		$terms     = get_the_terms( $product_id, 'product_cat' );
		$term      = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? reset( $terms ) : null;
		$excerpt   = $product->get_short_description();

		if ( '' === trim( wp_strip_all_tags( $excerpt ) ) ) {
			$excerpt = get_the_excerpt( $product_id );
		}

		echo '<article class="veltom-catalog-card">';

		if ( $settings['show_image'] ) {
			echo '<a class="veltom-catalog-card__media" href="' . esc_url( $permalink ) . '" aria-label="' . esc_attr( get_the_title( $product_id ) ) . '">';
			echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'veltom-catalog-card__image' ) ) );
			echo '</a>';
		}

		echo '<div class="veltom-catalog-card__body">';

		if ( $settings['show_category'] && $term ) {
			echo '<div class="veltom-catalog-card__category">' . esc_html( $term->name ) . '</div>';
		}

		if ( $settings['show_title'] ) {
			echo '<h3 class="veltom-catalog-card__title"><a href="' . esc_url( $permalink ) . '">' . esc_html( get_the_title( $product_id ) ) . '</a></h3>';
		}

		if ( $settings['show_excerpt'] && '' !== trim( wp_strip_all_tags( $excerpt ) ) ) {
			echo '<div class="veltom-catalog-card__excerpt">' . esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $excerpt ) ), $settings['excerpt_words'], '...' ) ) . '</div>';
		}

		echo '<div class="veltom-catalog-card__footer">';

		if ( $settings['show_price'] ) {
			$price_html = $product->get_price_html();

			if ( $price_html ) {
				echo '<div class="veltom-catalog-card__price">' . wp_kses_post( $price_html ) . '</div>';
			} else {
				echo '<div class="veltom-catalog-card__price veltom-catalog-card__price--empty" aria-hidden="true">&nbsp;</div>';
			}
		}

		echo '<div class="veltom-catalog-card__actions">';

		if ( $settings['show_add_to_cart'] ) {
			self::render_add_to_cart_button( $product, $settings );
		}

		if ( '' !== $settings['button_text'] ) {
			echo '<a class="veltom-catalog-card__button" href="' . esc_url( $permalink ) . '">' . esc_html( $settings['button_text'] ) . '</a>';
		}

		echo '</div>';
		echo '</div>';
		echo '</div>';
		echo '</article>';
	}

	/**
	 * Render catalog add-to-cart button.
	 *
	 * Simple products are added via WooCommerce AJAX. Products with options open the product page.
	 *
	 * @param WC_Product $product Product object.
	 * @param array      $settings Functional widget settings.
	 * @return void
	 */
	private static function render_add_to_cart_button( $product, $settings ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$product_id   = absint( $product->get_id() );
		$product_name = wp_strip_all_tags( $product->get_name() );
		$permalink    = get_permalink( $product_id );
		$sku          = $product->get_sku();
		$product_type = $product->get_type();
		$has_options  = method_exists( $product, 'has_options' ) && $product->has_options();

		$is_ajax_addable = ! $has_options && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
		if ( method_exists( $product, 'supports' ) ) {
			$is_ajax_addable = $is_ajax_addable && $product->supports( 'ajax_add_to_cart' );
		}

		echo '<div class="veltom-catalog-card__cart">';

		if ( $is_ajax_addable ) {
			$classes = array(
				'product_type_simple',
				'veltom-catalog-card__cart-button',
				'veltom-catalog-card__cart-button--ajax',
			);

			echo '<a href="' . esc_url( $product->add_to_cart_url() ) . '"';
			echo ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
			echo ' data-quantity="1"';
			echo ' data-product_id="' . esc_attr( $product_id ) . '"';
			echo ' data-product_sku="' . esc_attr( $sku ) . '"';
			echo ' data-tooltip="' . esc_attr( $settings['add_to_cart_text'] ) . '"';
			echo ' data-default-tooltip="' . esc_attr( $settings['add_to_cart_text'] ) . '"';
			echo ' data-added-text="' . esc_attr( $settings['added_to_cart_text'] ) . '"';
			echo ' aria-label="' . esc_attr( sprintf( 'Dodaj u korpu: %s', $product_name ) ) . '"';
			echo ' rel="nofollow">';
			echo self::get_cart_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</a>';
			echo '</div>';
			return;
		}

		if ( $has_options || in_array( $product_type, array( 'variable', 'grouped' ), true ) ) {
			$target = $settings['open_options_new_tab'] ? ' target="_blank" rel="noopener noreferrer nofollow"' : ' rel="nofollow"';

			echo '<a class="veltom-catalog-card__cart-button veltom-catalog-card__cart-button--options" href="' . esc_url( $permalink ) . '"' . $target . ' data-tooltip="' . esc_attr( $settings['options_button_text'] ) . '" aria-label="' . esc_attr( sprintf( 'Izaberite opciju: %s', $product_name ) ) . '">';
			echo self::get_cart_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</a>';
		}

		echo '</div>';
	}

	/**
	 * Get inline cart icon SVG.
	 *
	 * @return string
	 */
	private static function get_cart_icon_svg() {
		return '<span class="veltom-catalog-card__cart-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" focusable="false" role="img"><path fill="currentColor" d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2Zm10 0c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2ZM7.2 14.8h7.45c.75 0 1.41-.41 1.75-1.03L20 7.24A1 1 0 0 0 19.13 5H6.21L5.27 3H2v2h2l3.6 7.59-1.35 2.44C5.52 16.37 6.48 18 8 18h12v-2H8l1.1-2 .1.8ZM7.16 7h10.22l-2.76 5H9.53L7.16 7Z"/></svg></span>';
	}

	/**
	 * Get result count HTML.
	 *
	 * @param WP_Query $query Product query.
	 * @param array    $settings Functional widget settings.
	 * @param int      $page Current page.
	 * @return string
	 */
	public static function get_result_count_html( $query, $settings, $page ) {
		$settings = self::sanitize_widget_settings( $settings );

		if ( ! $settings['show_result_count'] ) {
			return '';
		}

		$total = (int) $query->found_posts;
		if ( $total <= 0 ) {
			return '<span class="veltom-catalog__result-count-text">Nema proizvoda za prikaz.</span>';
		}

		$per_page = max( 1, absint( $settings['products_per_page'] ) );
		$page     = max( 1, absint( $page ) );
		$first    = ( ( $page - 1 ) * $per_page ) + 1;
		$last     = min( $total, $page * $per_page );

		return '<span class="veltom-catalog__result-count-text">' . esc_html( sprintf( 'Prikazano %1$d–%2$d od %3$d proizvoda', $first, $last, $total ) ) . '</span>';
	}

	/**
	 * Get pagination HTML.
	 *
	 * @param int   $current_page Current page.
	 * @param int   $max_pages Max pages.
	 * @param array $settings Functional widget settings.
	 * @return string
	 */
	public static function get_pagination_html( $current_page, $max_pages, $settings ) {
		$settings = self::sanitize_widget_settings( $settings );

		if ( ! $settings['show_pagination'] || $max_pages <= 1 ) {
			return '';
		}

		$current_page = max( 1, absint( $current_page ) );
		$max_pages    = max( 1, absint( $max_pages ) );

		$pages = self::pagination_window( $current_page, $max_pages );

		ob_start();
		echo '<nav class="veltom-catalog__pagination" aria-label="Paginacija proizvoda">';

		if ( $current_page > 1 ) {
			echo '<button type="button" class="veltom-catalog__pagination-button veltom-catalog__pagination-button--prev" data-page="' . esc_attr( $current_page - 1 ) . '">Prethodna</button>';
		}

		$previous_was_gap = false;
		foreach ( $pages as $page ) {
			if ( 'gap' === $page ) {
				if ( ! $previous_was_gap ) {
					echo '<span class="veltom-catalog__pagination-gap">…</span>';
				}
				$previous_was_gap = true;
				continue;
			}

			$previous_was_gap = false;
			$page             = absint( $page );
			$is_active        = $page === $current_page;

			echo '<button type="button" class="veltom-catalog__pagination-button' . ( $is_active ? ' is-active' : '' ) . '" data-page="' . esc_attr( $page ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '>' . esc_html( $page ) . '</button>';
		}

		if ( $current_page < $max_pages ) {
			echo '<button type="button" class="veltom-catalog__pagination-button veltom-catalog__pagination-button--next" data-page="' . esc_attr( $current_page + 1 ) . '">Sledeća</button>';
		}

		echo '</nav>';

		return ob_get_clean();
	}

	/**
	 * Calculate a compact pagination window.
	 *
	 * @param int $current Current page.
	 * @param int $max Max pages.
	 * @return array
	 */
	private static function pagination_window( $current, $max ) {
		if ( $max <= 7 ) {
			return range( 1, $max );
		}

		$pages   = array( 1 );
		$start   = max( 2, $current - 1 );
		$end     = min( $max - 1, $current + 1 );

		if ( $start > 2 ) {
			$pages[] = 'gap';
		}

		for ( $i = $start; $i <= $end; $i++ ) {
			$pages[] = $i;
		}

		if ( $end < $max - 1 ) {
			$pages[] = 'gap';
		}

		$pages[] = $max;

		return $pages;
	}


	/**
	 * Get archive/category description HTML for the current catalog state.
	 *
	 * @param int   $category Selected product category ID.
	 * @param array $settings Functional widget settings.
	 * @return string
	 */
	public static function get_archive_description_html( $category, $settings ) {
		$settings = self::sanitize_widget_settings( $settings );
		$category = absint( $category );

		if ( ! $settings['show_archive_description'] && '' === trim( $settings['external_description_selector'] ) ) {
			return '';
		}

		$description = '';

		if ( $category > 0 ) {
			$term = get_term( $category, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) ) {
				$description = term_description( $term, 'product_cat' );
			}
		} elseif ( ! empty( $settings['base_category_id'] ) ) {
			$term = get_term( absint( $settings['base_category_id'] ), 'product_cat' );
			if ( $term && ! is_wp_error( $term ) ) {
				$description = term_description( $term, 'product_cat' );
			}
		} elseif ( function_exists( 'wc_get_page_id' ) ) {
			$shop_page_id = wc_get_page_id( 'shop' );
			if ( $shop_page_id && $shop_page_id > 0 ) {
				$shop_page = get_post( $shop_page_id );
				if ( $shop_page ) {
					$description = $shop_page->post_content;
				}
			}
		}

		$description = trim( $description );
		if ( '' === $description ) {
			return '';
		}

		return '<div class="veltom-catalog__archive-description-content">' . wp_kses_post( wpautop( $description ) ) . '</div>';
	}

	/**
	 * Render search form.
	 *
	 * @param array $settings Functional widget settings.
	 * @return string
	 */
	public static function get_search_html( $settings ) {
		$settings = self::sanitize_widget_settings( $settings );

		if ( ! $settings['show_search'] ) {
			return '';
		}

		ob_start();
		?>
		<form class="veltom-catalog__search" role="search">
			<label class="screen-reader-text" for="veltom-catalog-search-<?php echo esc_attr( wp_unique_id() ); ?>"><?php esc_html_e( 'Pretraga proizvoda', 'veltom-catalog-widgets' ); ?></label>
			<input class="veltom-catalog__search-input" type="search" value="" placeholder="<?php echo esc_attr( $settings['search_placeholder'] ); ?>" autocomplete="off" />
			<?php if ( $settings['show_search_button'] ) : ?>
				<button class="veltom-catalog__search-button" type="submit"><?php echo esc_html( $settings['search_button_text'] ); ?></button>
			<?php endif; ?>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render category filter HTML.
	 *
	 * @param array $settings Functional widget settings.
	 * @param int   $active_category Active category ID.
	 * @return string
	 */
	public static function get_categories_html( $settings, $active_category = 0 ) {
		$settings        = self::sanitize_widget_settings( $settings );
		$active_category = absint( $active_category );
		$active_category_ancestors = $active_category > 0 ? array_map( 'absint', get_ancestors( $active_category, 'product_cat' ) ) : array();

		if ( ! $settings['show_categories'] ) {
			return '';
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'orderby'    => 'menu_order',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}

		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : get_post_type_archive_link( 'product' );
		if ( ! $shop_url ) {
			$shop_url = home_url( '/' );
		}

		ob_start();
		?>
		<div class="veltom-catalog__categories">
			<div class="veltom-catalog__filter-title"><?php echo esc_html( $settings['categories_title'] ); ?></div>
			<ul class="veltom-catalog__category-list">
				<?php $is_all_active = 0 === $active_category; ?>
				<li class="veltom-catalog__category-item">
					<a href="<?php echo esc_url( $shop_url ); ?>" class="veltom-catalog__category-button<?php echo $is_all_active ? ' is-active' : ''; ?>" data-category="0" data-category-url="<?php echo esc_url( $shop_url ); ?>" aria-pressed="<?php echo $is_all_active ? 'true' : 'false'; ?>">
						<span class="veltom-catalog__category-name"><?php echo esc_html( $settings['all_categories_label'] ); ?></span>
					</a>
				</li>
				<?php foreach ( $terms as $term ) : ?>
					<?php
					$is_term_active = (int) $term->term_id === $active_category || in_array( (int) $term->term_id, $active_category_ancestors, true );
					$term_link      = get_term_link( $term, 'product_cat' );
					if ( is_wp_error( $term_link ) ) {
						$term_link = $shop_url;
					}
					?>
					<li class="veltom-catalog__category-item">
						<a href="<?php echo esc_url( $term_link ); ?>" class="veltom-catalog__category-button<?php echo $is_term_active ? ' is-active' : ''; ?>" data-category="<?php echo esc_attr( $term->term_id ); ?>" data-category-url="<?php echo esc_url( $term_link ); ?>" aria-pressed="<?php echo $is_term_active ? 'true' : 'false'; ?>">
							<span class="veltom-catalog__category-name"><?php echo esc_html( $term->name ); ?></span>
							<span class="veltom-catalog__category-count"><?php echo esc_html( $term->count ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render sorting select HTML.
	 *
	 * @param array  $settings Functional widget settings.
	 * @param string $active Active sorting mode.
	 * @return string
	 */
	public static function get_sorting_html( $settings, $active = 'menu_order' ) {
		$settings = self::sanitize_widget_settings( $settings );

		if ( ! $settings['show_sorting'] ) {
			return '';
		}

		$active  = self::sanitize_sorting( $active );
		$options = array(
			'menu_order' => 'Podrazumevano',
			'date_desc'  => 'Najnovije',
			'title_asc'  => 'Naziv A–Z',
			'title_desc' => 'Naziv Z–A',
			'price_asc'  => 'Cena rastuće',
			'price_desc' => 'Cena opadajuće',
		);

		ob_start();
		?>
		<label class="veltom-catalog__sorting">
			<span class="veltom-catalog__sorting-label"><?php echo esc_html( $settings['sorting_label'] ); ?></span>
			<select class="veltom-catalog__sorting-select">
				<?php foreach ( $options as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $active, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php

		return ob_get_clean();
	}
}
