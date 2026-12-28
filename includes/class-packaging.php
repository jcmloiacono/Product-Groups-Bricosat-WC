<?php
/** Danea packaging choices and per-unit cart pricing. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_Packaging {
	const OPTION = 'ek00_packaging';
	const FIELD = 'ek00_packaging_code';
	public const ORDER_CODE = '_ek00_packaging_code';
	private const ORDER_UNIT_SURCHARGE = '_ek00_packaging_unit_surcharge';
	private static $cart_prices;
	private static $recalculate_cart = false;

	public static function init() {
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'select_cart_packaging' ), 10, 4 );
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( __CLASS__, 'store_api_packaging' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item', array( __CLASS__, 'set_cart_product' ) );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'set_cart_product' ) );
		add_action( 'woocommerce_restore_cart_item', array( __CLASS__, 'restore_cart_product' ), 10, 2 );
		add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'refresh_session_totals' ) );
		foreach ( array( 'price', 'regular_price', 'sale_price' ) as $property ) {
			add_filter( 'woocommerce_product_get_' . $property, array( __CLASS__, 'add_supplement' ), 100, 2 );
		}
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_cart_packaging' ), 10, 2 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_order_packaging' ), 10, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hide_order_packaging_meta' ) );
		add_action( 'wc_ajax_ek00_packaging_total', array( __CLASS__, 'send_total' ) );
	}

	public static function code( $value ) {
		return is_string( $value ) ? strtoupper( trim( $value ) ) : '';
	}

	public static function options_for( $product ) {
		return self::catalog_options_for( $product, self::OPTION, 'meta_easyfatt_libero_1' );
	}

	public static function catalog_options_for( $product, $option_name, $meta_key ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return array();
		}
		$catalog = (array) get_option( $option_name, array() );
		if ( ! $catalog ) {
			return array();
		}
		$codes = preg_split( '/[\s,;|]+/', self::code( get_post_meta( $product->get_id(), $meta_key, true ) ), -1, PREG_SPLIT_NO_EMPTY );
		$options = array();
		foreach ( $codes as $code ) {
			if ( isset( $catalog[ $code ] ) ) {
				$options[ $code ] = $catalog[ $code ];
			}
		}
		return $options;
	}

	public static function select_cart_packaging( $data, $product_id, $variation_id, $quantity ) {
		$product = wc_get_product( $variation_id ?: $product_id );
		$options = self::options_for( $product );
		$submitted = $data[ self::FIELD ] ?? wp_unslash( $_POST[ self::FIELD ] ?? '' );
		$code = self::code( $submitted );
		if ( ! is_string( $submitted ) || ( '' !== $code && ! isset( $options[ $code ] ) ) ) {
			self::reject_choice( 'ek00_invalid_packaging', __( 'Seleziona una confezione disponibile per questo prodotto.', 'bricosat-group' ) );
		}
		$request = wp_unslash( $_POST );
		$configuration = Bricosat_Boxes::from_request( $product, $options[ $code ] ?? null, $request, $quantity );
		if ( is_wp_error( $configuration ) ) {
			self::reject_choice( $configuration->get_error_code(), $configuration->get_error_message() );
		}
		if ( $options && $product->is_sold_individually() && WC()->cart && ! empty( WC()->cart->get_cart_item_quantities()[ $product->get_stock_managed_by_id() ] ) ) {
			self::reject_choice( 'ek00_sold_individually', __( 'Questo prodotto può essere acquistato una sola volta per ordine.', 'bricosat-group' ) );
		}
		if ( '' === $code ) {
			unset( $data[ self::FIELD ] );
		} else {
			$data[ self::FIELD ] = $code;
		}
		return Bricosat_Boxes::cart_identity( array_replace( $data, $configuration ) );
	}

	private static function reject_choice( $code, $message ) {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException( $code, $message, 400 );
		}
		throw new Exception( $message );
	}

	public static function store_api_packaging( $data, $request ) {
		$code = $request['extensions']['evoklima-packaging']['code'] ?? null;
		if ( null !== $code ) {
			$data['cart_item_data'][ self::FIELD ] = $code;
		}
		return $data;
	}

	public static function cart_option( $item ) {
		$code = $item[ self::FIELD ] ?? '';
		return '' === $code ? null : ( self::options_for( $item['data'] )[ $code ] ?? null );
	}

	public static function set_cart_product( $item ) {
		$product = $item['data'];
		$title = Evoklima_Variant_Titles::product_title( $product );
		$rename = $title !== $product->get_name();
		$option = self::cart_option( $item );
		$box = Bricosat_Boxes::box_for( $item );
		$surcharge = $option || $box ? Bricosat_Boxes::unit_surcharge( $option, $box, $item ) : null;
		if ( doing_filter( 'woocommerce_get_cart_item_from_session' ) && $surcharge !== ( $item['_ek00_cart_surcharge'] ?? null ) ) {
			self::$recalculate_cart = true;
		}
		// Keep the full title and packaging price on the cart line's own product object.
		if ( $rename || null !== $surcharge || isset( self::$cart_prices[ $product ] ) ) {
			$item['data'] = clone $product;
		}
		if ( $rename ) {
			$item['data']->set_name( $title );
		}
		if ( null !== $surcharge ) {
			self::$cart_prices ??= new WeakMap();
			self::$cart_prices[ $item['data'] ] = $surcharge;
			$item['_ek00_cart_surcharge'] = $surcharge;
		} else {
			unset( $item['_ek00_cart_surcharge'] );
		}
		return $item;
	}

	public static function restore_cart_product( $key, $cart ) {
		$items = $cart->get_cart_contents();
		$items[ $key ] = self::set_cart_product( $items[ $key ] );
		$cart->set_cart_contents( $items );
	}

	public static function change_cart_packaging( $cart, $items, $key, $code, $quantity ) {
		$item = $items[ $key ];
		$product = $item['data'];
		$options = self::options_for( $product );
		$current_code = $item[ self::FIELD ] ?? '';
		if ( ! $product->is_type( 'simple' ) || $code === $current_code || ( '' !== $code && ! isset( $options[ $code ] ) ) ) {
			return new WP_Error( 'ek00_invalid_packaging', __( 'Seleziona una confezione disponibile per questo prodotto.', 'bricosat-group' ) );
		}

		// Keep any extra cart item data that distinguishes this line in WooCommerce.
		$cart_item_data = array_diff_key( $item, array_flip( array(
			'key', 'product_id', 'variation_id', 'variation', 'quantity', 'data', 'data_hash',
			'line_subtotal', 'line_subtotal_tax', 'line_total', 'line_tax', 'line_tax_data', '_ek00_cart_surcharge',
		) ) );
		if ( '' === $code ) {
			unset( $item[ self::FIELD ], $cart_item_data[ self::FIELD ] );
		} else {
			$item[ self::FIELD ] = $cart_item_data[ self::FIELD ] = $code;
		}
		$selected = $options[ $code ] ?? null;
		$pack_size = ! empty( $selected['fixed_quantity'] ) ? (int) $selected['capacity'] : ( $item[ Bricosat_Boxes::PACK_SIZE ] ?? 1 );
		if ( '' === $code || $pack_size <= 1 ) {
			unset( $item[ Bricosat_Boxes::PACK_SIZE ], $cart_item_data[ Bricosat_Boxes::PACK_SIZE ] );
		} else {
			$item[ Bricosat_Boxes::PACK_SIZE ] = $cart_item_data[ Bricosat_Boxes::PACK_SIZE ] = $pack_size;
		}
		$new_key = $cart->generate_cart_id( $item['product_id'], $item['variation_id'], $item['variation'], Bricosat_Boxes::cart_identity( $cart_item_data ) );
		$destination = $new_key !== $key ? ( $items[ $new_key ] ?? null ) : null;
		$new_quantity = $quantity + ( $destination['quantity'] ?? 0 );
		$previous_quantity = wc_stock_amount( $item['quantity'] );
		$configuration_check = Bricosat_Boxes::validate_item( $item, $new_quantity );
		if ( is_wp_error( $configuration_check ) ) {
			return $configuration_check;
		}
		$item = self::set_cart_product( $item );

		$quantity_limits = new Automattic\WooCommerce\StoreApi\Utilities\QuantityLimits();
		if ( $quantity !== $previous_quantity && ! $quantity_limits->get_cart_item_quantity_limits( $items[ $key ] )['editable'] ) {
			return new WP_Error( 'ek00_readonly_quantity', __( 'La quantità di questo prodotto non può essere modificata.', 'bricosat-group' ) );
		}
		if ( $destination || $quantity !== $previous_quantity ) {
			$validation = $quantity_limits->validate_cart_item_quantity( $new_quantity, $destination ?? $item );
			if ( is_wp_error( $validation ) ) {
				return $validation;
			}
		}
		if ( $quantity > $previous_quantity ) {
			$total_quantity = ( $cart->get_cart_item_quantities()[ $product->get_stock_managed_by_id() ] ?? 0 ) - $previous_quantity + $quantity;
			if ( ! $product->has_enough_stock( $total_quantity ) ) {
				return new WP_Error( 'ek00_insufficient_stock', __( 'La quantità richiesta non è disponibile.', 'bricosat-group' ) );
			}
		}

		$updated = $destination ?? $item;
		$updated['key'] = $new_key;
		$updated['quantity'] = $new_quantity;
		if ( $destination ) {
			unset( $items[ $key ] );
			$items[ $new_key ] = $updated;
		} else {
			$new_items = array();
			foreach ( $items as $item_key => $line ) {
				$new_items[ $item_key === $key ? $new_key : $item_key ] = $item_key === $key ? $updated : $line;
			}
			$items = $new_items;
		}

		// Commit both changes together, including when quantities are combined.
		$cart->set_cart_contents( apply_filters( 'woocommerce_cart_contents_changed', $items ) );
		$removed_items = $cart->get_removed_cart_contents();
		unset( $removed_items[ $new_key ] );
		$cart->set_removed_cart_contents( $removed_items );
		$cart->calculate_totals();
		( new WC_Cart_Session( $cart ) )->persistent_cart_update();

		return array( 'key' => $new_key, 'merged' => null !== $destination );
	}

	public static function refresh_session_totals( $cart ) {
		if ( self::$recalculate_cart ) {
			self::$recalculate_cart = false;
			$cart->calculate_totals();
		}
	}

	public static function add_supplement( $price, $product ) {
		if ( '' === $price || ! isset( self::$cart_prices[ $product ] ) ) {
			return $price;
		}
		return (string) ( (float) $price + self::$cart_prices[ $product ] );
	}

	private static function label( $option ) {
		return $option['code'] . ' – ' . $option['description'];
	}

	public static function selector_label( $option ) {
		$surcharge = html_entity_decode( wp_strip_all_tags( wc_price( $option['surcharge'], array( 'in_span' => false ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( ! empty( $option['fixed_quantity'] ) ) {
			/* translators: 1: packaging name, 2: fixed pack size, 3: surcharge per pack. */
			return sprintf( __( '%1$s · %2$d pz fissi (+%3$s/conf.)', 'bricosat-group' ), self::label( $option ), $option['capacity'], $surcharge );
		}
		return self::label( $option ) . ' (+' . $surcharge . '/conf.)';
	}

	public static function cart_selector_options( $item ) {
		$options = self::options_for( $item['data'] );
		if ( ! $options && empty( $item[ self::FIELD ] ) ) {
			return array();
		}
		$choices = array( array( 'code' => '', 'label' => __( 'Senza confezione', 'bricosat-group' ) ) );
		foreach ( $options as $option ) {
			$choices[] = array( 'code' => $option['code'], 'label' => self::selector_label( $option ) );
		}
		return $choices;
	}

	public static function cart_packaging_label( $item ) {
		if ( '' === ( $item[ self::FIELD ] ?? '' ) ) {
			return self::options_for( $item['data'] ) ? __( 'Senza confezione', 'bricosat-group' ) : '';
		}
		$option = self::cart_option( $item );
		return $option ? self::label( $option ) : $item[ self::FIELD ] . ' – ' . __( 'Non disponibile', 'bricosat-group' );
	}

	public static function display_cart_packaging( $data, $item ) {
		$label = self::cart_packaging_label( $item );
		if ( '' !== $label ) {
			$data[] = array(
				'key' => __( 'Confezione', 'bricosat-group' ),
				'value' => $label,
			);
		}
		foreach ( Bricosat_Boxes::details( $item ) as $label => $value ) {
			$data[] = array( 'key' => $label, 'value' => $value );
		}
		return $data;
	}

	public static function check_cart() {
		foreach ( WC()->cart->get_cart() as $item ) {
			$configuration_check = Bricosat_Boxes::validate_item( $item, $item['quantity'] );
			if ( is_wp_error( $configuration_check ) && ! wc_has_notice( $configuration_check->get_error_message(), 'error' ) ) {
				wc_add_notice( $configuration_check->get_error_message(), 'error' );
			}
			$code = $item[ self::FIELD ] ?? '';
			if ( '' !== $code && ! self::cart_option( $item ) ) {
				/* translators: %s: product name. */
				$message = sprintf( __( 'La confezione di “%s” non è disponibile. Rimuovi la riga e aggiungi di nuovo il prodotto.', 'bricosat-group' ), $item['data']->get_name() );
				if ( ! wc_has_notice( $message, 'error' ) ) {
					wc_add_notice( $message, 'error' );
				}
			}
		}
	}

	public static function save_order_packaging( $item, $cart_key, $cart_item ) {
		$label = self::cart_packaging_label( $cart_item );
		if ( '' !== $label ) {
			$item->add_meta_data( 'Confezione', $label, true );
		}
		foreach ( Bricosat_Boxes::details( $cart_item ) as $key => $value ) {
			$item->add_meta_data( $key, $value, true );
		}
		if ( ! empty( $cart_item[ Bricosat_Boxes::FIELD ] ) ) {
			$item->add_meta_data( Bricosat_Boxes::ORDER_CODE, $cart_item[ Bricosat_Boxes::FIELD ], true );
		}
		$option = self::cart_option( $cart_item );
		if ( ! $option ) {
			return;
		}
		$item->add_meta_data( self::ORDER_CODE, $option['code'], true );
		$item->add_meta_data( self::ORDER_UNIT_SURCHARGE, (float) $option['surcharge'] / ( $cart_item[ Bricosat_Boxes::PACK_SIZE ] ?? 1 ), true );
	}

	public static function hide_order_packaging_meta( $keys ) {
		return array_merge( $keys, array( self::ORDER_CODE, self::ORDER_UNIT_SURCHARGE, Bricosat_Boxes::ORDER_CODE ) );
	}

	public static function total_html( $product, $quantity, $option = null, array $configuration = array() ) {
		$box = Bricosat_Boxes::box_for( array( 'data' => $product ) + $configuration );
		$price = (float) $product->get_price() + Bricosat_Boxes::unit_surcharge( $option, $box, $configuration );
		return wc_price( wc_get_price_to_display( $product, array( 'qty' => $quantity, 'price' => $price ) ) );
	}

	public static function send_total() {
		$id = absint( $_POST['product_id'] ?? 0 );
		$quantity = isset( $_POST['quantity'] ) && is_scalar( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 0;
		$submitted = wp_unslash( $_POST[ self::FIELD ] ?? '' );
		$code = self::code( $submitted );
		$product = wc_get_product( $id );
		if ( ! $product || ! $product->is_type( 'simple' ) || 'publish' !== $product->get_status() || get_post_field( 'post_password', $id ) || ! $product->is_purchasable() || ! $product->is_in_stock() || $quantity < $product->get_min_purchase_quantity() ) {
			wp_send_json_error( null, 400 );
		}
		$options = self::options_for( $product );
		if ( ! is_string( $submitted ) || ( '' !== $code && ! isset( $options[ $code ] ) ) ) {
			wp_send_json_error( null, 400 );
		}
		$maximum = $product->get_max_purchase_quantity();
		if ( ( $maximum > 0 && $quantity > $maximum ) || ( $product->is_sold_individually() && 1 !== (int) $quantity ) || ! is_finite( (float) $quantity ) ) {
			wp_send_json_error( null, 400 );
		}
		$configuration = Bricosat_Boxes::from_request( $product, $options[ $code ] ?? null, wp_unslash( $_POST ), $quantity );
		if ( is_wp_error( $configuration ) ) {
			wp_send_json_error( array( 'message' => $configuration->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'total' => wp_kses_post( self::total_html( $product, $quantity, $options[ $code ] ?? null, $configuration ) ) ) );
	}
}
