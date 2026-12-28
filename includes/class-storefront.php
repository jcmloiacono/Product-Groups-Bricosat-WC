<?php
/** WooCommerce display hooks, view data, and storefront assets. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_Storefront {
	private static $single_table_rendered = false;

	public static function init() {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'remove_parent_add_to_cart' ), 1 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'remove_parent_price' ), 1 );
		add_filter( 'woocommerce_get_stock_html', array( __CLASS__, 'hide_parent_stock_html' ), 10, 2 );
		add_action( 'woodmart_after_product_content', array( __CLASS__, 'render_single_variants' ), 5 );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'render_single_variants' ), 5 );
		add_filter( 'woodmart_product_label_output', array( __CLASS__, 'group_stock_label' ), 20 );
		add_filter( 'wc_get_template_part', array( __CLASS__, 'search_group_template' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'woocommerce_add_to_cart_redirect', array( __CLASS__, 'redirect_group_form' ) );
		add_filter( 'woocommerce_product_add_to_cart_url', array( __CLASS__, 'option_product_url' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'option_product_text' ), 10, 2 );
		add_filter( 'woocommerce_product_supports', array( __CLASS__, 'option_product_supports' ), 10, 3 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'standalone_selector' ) );
	}

	public static function remove_parent_add_to_cart() {
		global $product;
		if ( Evoklima_00_Product_Groups::is_parent( $product ) || Evoklima_00_Product_Groups::variants_for_parent( $product ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		}
	}

	public static function remove_parent_price() {
		global $product;
		if ( Evoklima_00_Product_Groups::is_parent( $product ) || Evoklima_00_Product_Groups::variants_for_parent( $product ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		}
	}

	public static function hide_parent_stock_html( $html, $product ) {
		return Evoklima_00_Product_Groups::is_parent( $product ) ? '' : $html;
	}

	public static function render_single_variants() {
		global $product;
		if ( self::$single_table_rendered || ! $product instanceof WC_Product || get_queried_object_id() !== $product->get_id() ) {
			return;
		}
		$rows = Evoklima_00_Product_Groups::variants_for_parent( $product );
		if ( ! $rows && ! Evoklima_00_Product_Groups::is_parent( $product ) ) {
			return;
		}
		self::$single_table_rendered = true;
		$title = Evoklima_00_Product_Groups::title_for( $product );
		require dirname( __DIR__ ) . '/templates/single-group.php';
	}

	public static function group_stock_label( $labels ) {
		global $product;
		if ( ! is_singular( 'product' ) || ! $product instanceof WC_Product || get_queried_object_id() !== $product->get_id() || $product->is_in_stock() ) {
			return $labels;
		}
		foreach ( Evoklima_00_Product_Groups::variants_for_parent( $product ) as $row ) {
			$variant = wc_get_product( $row->ID );
			if ( $variant && $variant->is_in_stock() && $variant->is_purchasable() ) {
				return array_filter( $labels, static function ( $label ) {
					return ! str_contains( $label, 'out-of-stock product-label' );
				} );
			}
		}
		return $labels;
	}

	public static function search_group_template( $template, $slug, $name ) {
		if ( 'content' !== $slug || 'product' !== $name || 'search' !== get_query_var( 'ek00_product_query' ) || ! in_the_loop() || wc_get_loop_prop( 'is_shortcode' ) ) {
			return $template;
		}

		global $product;
		return Evoklima_00_Product_Groups::variants_for_parent( $product ) && $product->is_visible() ? dirname( __DIR__ ) . '/templates/search-group.php' : $template;
	}

	public static function render_search_group( $product ) {
		$url = $product->get_permalink();
		$title = Evoklima_00_Product_Groups::title_for( $product );
		$rows = Evoklima_00_Product_Groups::variants_for_parent( $product );
		$image_product = $product;
		if ( ! $product->get_image_id() ) {
			foreach ( $rows as $row ) {
				$variant = wc_get_product( $row->ID );
				if ( $variant && $variant->get_image_id() ) {
					$image_product = $variant;
					break;
				}
			}
		}
		require dirname( __DIR__ ) . '/templates/search-group-details.php';
	}

	private static function render_variant_table( $rows, $group_id, $group_title ) {
		if ( ! $rows ) {
			echo '<p class="ek00-empty">Nessuna variante trovata.</p>';
			return;
		}
		$variants = array();
		foreach ( $rows as $row ) {
			$product = wc_get_product( $row->ID );
			if ( $product ) {
				$reference = self::variant_reference( Evoklima_Variant_Titles::product_title( $product ), $group_title );
				$variants[] = array(
					'product'       => $product,
					'reference'     => $reference,
					'is_promo'      => str_ends_with( strtoupper( trim( $product->get_sku() ) ), 'P' ),
					'supplier_code' => self::supplier_sort_code( $product ),
					'sort_key'      => self::reference_sort_key( $reference ),
				);
			}
		}
		usort( $variants, static function ( $left, $right ) {
			$promo_priority = $left['is_promo'] <=> $right['is_promo'];
			if ( 0 !== $promo_priority ) {
				return $promo_priority;
			}
			$left_code = $left['supplier_code'];
			$right_code = $right['supplier_code'];
			$code_order = ( '' === $left_code ) <=> ( '' === $right_code );
			$code_order = $code_order ?: strnatcasecmp( $left_code, $right_code );
			if ( 0 !== $code_order ) {
				return $code_order;
			}

			// Preserve the existing size order for duplicate or missing supplier product codes.
			$left_key = $left['sort_key'];
			$right_key = $right['sort_key'];
			$priority = ( $right_key[0] ?? 0 ) <=> ( $left_key[0] ?? 0 );
			$length = max( count( $left_key ), count( $right_key ) );
			return $priority ?: array_pad( $left_key, $length, 0 ) <=> array_pad( $right_key, $length, 0 );
		} );
		require dirname( __DIR__ ) . '/templates/variant-table.php';
	}

	private static function render_variant_row( $product, $reference ) {
		$form_id = wp_unique_id( 'ek00-cart-' );
		$purchasable = $product->is_purchasable() && $product->is_in_stock();
		$can_add = $purchasable && $product->is_type( 'simple' );
		$minimum = $product->get_min_purchase_quantity();
		$maximum = $product->get_max_purchase_quantity();
		$options = $can_add ? Evoklima_Packaging::options_for( $product ) : array();
		$box_options = $can_add ? Bricosat_Boxes::options_for( $product ) : array();
		$on_backorder = $can_add && ( 'outofstock' === $product->get_stock_status() || $product->is_on_backorder( $minimum ) );
		$total = $can_add ? Evoklima_Packaging::total_html( $product, $minimum ) : '–';
		require dirname( __DIR__ ) . '/templates/variant-row.php';
	}

	private static function variant_reference( $title, $group_title ) {
		$title = trim( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$group_title = trim( html_entity_decode( $group_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' === $group_title ) {
			return $title;
		}

		$prefix = preg_quote( $group_title, '~' );
		$reference = preg_replace( '~^' . $prefix . '(?=$|[^\p{L}\p{N}])\s*(?:[.,:;–—-](?:\s+|$))*~iu', '', $title, 1 );
		return '' === $reference ? '–' : ( $reference ?? $title );
	}

	private static function supplier_sort_code( $product ): string {
		$code = trim( (string) $product->get_meta( 'meta_product_supplierproductcode' ) );
		if ( 0 === strcasecmp( $code, 'NO' ) ) {
			return '';
		}
		// Compare padded numeric parts by value even inside alphanumeric codes.
		return preg_replace( '/(?<![0-9])0+(?=[0-9])/', '', $code );
	}

	private static function reference_sort_key( $reference ) {
		$reference = strtr( $reference, array(
			'⅛' => ' 1/8', '¼' => ' 1/4', '⅜' => ' 3/8', '½' => ' 1/2', '⅝' => ' 5/8', '¾' => ' 3/4', '⅞' => ' 7/8',
		) );
		$fraction = '(?:(\d+)[\h-]+)?(\d+)\h*[/\x5c⁄]\h*(\d+)';
		$number = '(?:' . $fraction . '|\d+(?:[.,]\d+)?)';
		$unit = '(?:["″”]|(?:mm|cm|m)\b)';
		$dimension = $number . '(?:\h*' . $unit . ')?';

		if ( ! preg_match( '~^\h*(?:da\h+|[Ø⌀]\h*)?(' . $dimension . '(?:\h*[x×]\h*' . $dimension . ')*)(?=$|[\s.,;:)–—-])~iu', $reference, $match ) ) {
			return array();
		}
		preg_match_all( '~(?<value>' . $number . ')(?:\h*(?<unit>' . $unit . '))?~iu', $match[1], $dimensions, PREG_SET_ORDER );
		$scales = array( '"' => 25.4, '″' => 25.4, '”' => 25.4, 'mm' => 1, 'cm' => 10, 'm' => 1000 );
		$default_scale = null;
		foreach ( $dimensions as $part ) {
			$scale = $scales[ strtolower( $part['unit'] ?? '' ) ] ?? null;
			$default_scale = $scale ?? $default_scale;
		}

		// Unitless sizes have their own order, since their scale cannot be compared to explicit units.
		$key = array( null === $default_scale ? 1 : 2 );
		foreach ( $dimensions as $part ) {
			$value = $part['value'];
			if ( preg_match( '~^' . $fraction . '$~u', $value, $fraction_parts ) ) {
				if ( 0 === (int) $fraction_parts[3] ) {
					return array();
				}
				$value = (int) $fraction_parts[1] + (int) $fraction_parts[2] / (int) $fraction_parts[3];
			} else {
				$value = (float) str_replace( ',', '.', $value );
			}
			$scale = $scales[ strtolower( $part['unit'] ?? '' ) ] ?? $default_scale ?? 1;
			$key[] = $value * $scale;
		}
		return $key;
	}

	public static function enqueue_assets() {
		if ( is_singular( 'product' ) || 'search' === get_query_var( 'ek00_product_query' ) ) {
			wp_enqueue_style( 'evoklima-00-product-groups', plugins_url( 'assets/css/product-groups.css', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION );
			wp_enqueue_script( 'ek00-variant-table', plugins_url( 'assets/js/variant-table.js', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION, true );
			wp_enqueue_script( 'ek00-packaging-picker', plugins_url( 'assets/js/packaging-picker.js', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION, true );
			wp_localize_script(
				'ek00-variant-table',
				'ek00VariantTable',
				array(
					'totalUrl'         => WC_AJAX::get_endpoint( 'ek00_packaging_total' ),
					'cartUrl'          => WC_AJAX::get_endpoint( 'ek00_group_cart' ),
					'cartUpdateUrl'    => wp_make_link_relative( rest_url( 'wc/store/v1/cart/update-item' ) ),
					'cartRemoveUrl'    => wp_make_link_relative( rest_url( 'wc/store/v1/cart/remove-item' ) ),
					'cartPackagingUrl' => WC_AJAX::get_endpoint( 'ek00_update_cart_packaging' ),
					'cartEmpty'        => __( 'Nessuna variante di questo gruppo nel carrello.', 'bricosat-group' ),
					'cartUnavailable'  => __( 'Riepilogo del carrello non disponibile.', 'bricosat-group' ),
					'cartUpdated'      => __( 'Quantità aggiornata.', 'bricosat-group' ),
					'cartSaving'       => __( 'Salvataggio in corso…', 'bricosat-group' ),
					'cartPackagingUpdated' => __( 'Confezione aggiornata.', 'bricosat-group' ),
					'cartPackagingMerged'  => __( 'Confezione aggiornata. Le quantità della stessa confezione sono state unite.', 'bricosat-group' ),
					'cartRemoved'      => __( 'Riga rimossa dal carrello.', 'bricosat-group' ),
					'cartUpdateError'  => __( 'Impossibile aggiornare il carrello. Riprova.', 'bricosat-group' ),
					/* translators: 1: pieces in each box, 2: maximum pieces in each box. */
					'boxCapacity'      => __( '%1$s/%2$s pz per box', 'bricosat-group' ),
					'boxFixedQuantity' => __( '%s pz per box · Qtà fissa', 'bricosat-group' ),
					'boxFixedPackSize' => __( 'La quantità fissa del box deve essere divisibile per i pezzi per confezione.', 'bricosat-group' ),
					'boxTooSmall'      => __( 'La confezione non entra nel box selezionato.', 'bricosat-group' ),
					'boxTooFull'       => __( 'Riduci le confezioni o i pezzi per box.', 'bricosat-group' ),
					'packingQuantity'  => __( 'Controlla la quantità totale e i pezzi per confezione.', 'bricosat-group' ),
				)
			);
		}
	}

	public static function redirect_group_form( $url ) {
		if ( $url || empty( $_POST['ek00_group_form'] ) || 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			return $url;
		}
		return wp_validate_redirect( wp_get_raw_referer() ?: wc_get_cart_url(), wc_get_cart_url() );
	}

	public static function option_product_url( $url, $product ) {
		return self::has_order_options( $product ) ? $product->get_permalink() : $url;
	}

	public static function option_product_text( $text, $product ) {
		if ( ! $product->is_in_stock() ) {
			return $text;
		}
		if ( Evoklima_Packaging::options_for( $product ) ) {
			return __( 'Scegli confezione', 'bricosat-group' );
		}
		return Bricosat_Boxes::options_for( $product ) ? __( 'Scegli box', 'bricosat-group' ) : $text;
	}

	public static function option_product_supports( $supported, $feature, $product ) {
		return 'ajax_add_to_cart' === $feature && self::has_order_options( $product ) ? false : $supported;
	}

	private static function has_order_options( $product ) {
		return Evoklima_Packaging::options_for( $product ) || Bricosat_Boxes::options_for( $product );
	}

	public static function standalone_selector() {
		global $product;
		$options = Evoklima_Packaging::options_for( $product );
		$box_options = Bricosat_Boxes::options_for( $product );
		if ( ! $options && ! $box_options ) {
			return;
		}
		$form_id = '';
		$box_id = wp_unique_id( 'ek00-standalone-box-' );
		$minimum = $product->get_min_purchase_quantity();
		$maximum = $product->get_max_purchase_quantity();
		require dirname( __DIR__ ) . '/templates/standalone-box.php';
	}

	public static function render_selector( $options, $id, $form_id = '' ) {
		require dirname( __DIR__ ) . '/templates/packaging-selector.php';
	}
}
