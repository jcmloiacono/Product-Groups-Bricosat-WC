<?php
/** Danea packaging choices and per-unit cart pricing. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_Packaging {
	const OPTION = 'ek00_packaging';
	const FIELD = 'ek00_packaging_code';
	private const ORDER_CODE = '_ek00_packaging_code';
	private const ORDER_UNIT_SURCHARGE = '_ek00_packaging_unit_surcharge';
	private static $cart_prices;
	private static $recalculate_cart = false;

	public static function init() {
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'select_cart_packaging' ), 10, 3 );
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( __CLASS__, 'store_api_packaging' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item', array( __CLASS__, 'set_cart_product' ) );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'set_cart_product' ) );
		add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'refresh_session_totals' ) );
		foreach ( array( 'price', 'regular_price', 'sale_price' ) as $property ) {
			add_filter( 'woocommerce_product_get_' . $property, array( __CLASS__, 'add_supplement' ), 100, 2 );
		}
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_cart_packaging' ), 10, 2 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_order_packaging' ), 10, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hide_order_packaging_meta' ) );
		add_filter( 'woocommerce_add_to_cart_redirect', array( __CLASS__, 'redirect_group_form' ) );
		add_filter( 'woocommerce_product_add_to_cart_url', array( __CLASS__, 'option_product_url' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'option_product_text' ), 10, 2 );
		add_filter( 'woocommerce_product_supports', array( __CLASS__, 'option_product_supports' ), 10, 3 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'standalone_selector' ) );
		add_action( 'wc_ajax_ek00_packaging_total', array( __CLASS__, 'send_total' ) );
	}

	public static function code( $value ) {
		return is_string( $value ) ? strtoupper( trim( $value ) ) : '';
	}

	public static function options_for( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return array();
		}
		$catalog = (array) get_option( self::OPTION, array() );
		if ( ! $catalog ) {
			return array();
		}
		$codes = preg_split( '/[\s,;|]+/', self::code( get_post_meta( $product->get_id(), 'meta_easyfatt_libero_1', true ) ), -1, PREG_SPLIT_NO_EMPTY );
		$options = array();
		foreach ( $codes as $code ) {
			if ( isset( $catalog[ $code ] ) ) {
				$options[ $code ] = $catalog[ $code ];
			}
		}
		return $options;
	}

	public static function select_cart_packaging( $data, $product_id, $variation_id ) {
		$product = wc_get_product( $variation_id ?: $product_id );
		$options = self::options_for( $product );
		$submitted = $data[ self::FIELD ] ?? wp_unslash( $_POST[ self::FIELD ] ?? '' );
		$code = self::code( $submitted );
		if ( ! is_string( $submitted ) || ( '' !== $code && ! isset( $options[ $code ] ) ) ) {
			self::reject_choice( 'ek00_invalid_packaging', __( 'Seleziona una confezione disponibile per questo prodotto.', 'evoklima-00-groups' ) );
		}
		if ( $options && $product->is_sold_individually() && WC()->cart && ! empty( WC()->cart->get_cart_item_quantities()[ $product->get_stock_managed_by_id() ] ) ) {
			self::reject_choice( 'ek00_sold_individually', __( 'Questo prodotto può essere acquistato una sola volta per ordine.', 'evoklima-00-groups' ) );
		}
		if ( '' === $code ) {
			unset( $data[ self::FIELD ] );
		} else {
			$data[ self::FIELD ] = $code;
		}
		return $data;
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

	private static function cart_option( $item ) {
		$code = $item[ self::FIELD ] ?? '';
		return '' === $code ? null : ( self::options_for( $item['data'] )[ $code ] ?? null );
	}

	public static function set_cart_product( $item ) {
		$option = self::cart_option( $item );
		$surcharge = $option['surcharge'] ?? null;
		if ( doing_filter( 'woocommerce_get_cart_item_from_session' ) && $surcharge !== ( $item['_ek00_cart_surcharge'] ?? null ) ) {
			self::$recalculate_cart = true;
		}
		if ( $option ) {
			// The same SKU can have different prices per cart line. Never change the catalog product object.
			$item['data'] = clone $item['data'];
			self::$cart_prices ??= new WeakMap();
			self::$cart_prices[ $item['data'] ] = (float) $surcharge;
			$item['_ek00_cart_surcharge'] = $surcharge;
		} else {
			if ( isset( self::$cart_prices[ $item['data'] ] ) ) {
				$item['data'] = clone $item['data'];
			}
			unset( $item['_ek00_cart_surcharge'] );
		}
		return $item;
	}

	public static function change_cart_packaging( $cart, $items, $key, $code, $quantity ) {
		$item = $items[ $key ];
		$product = $item['data'];
		$options = self::options_for( $product );
		$current_code = $item[ self::FIELD ] ?? '';
		if ( ! $product->is_type( 'simple' ) || $code === $current_code || ( '' !== $code && ! isset( $options[ $code ] ) ) ) {
			return new WP_Error( 'ek00_invalid_packaging', __( 'Seleziona una confezione disponibile per questo prodotto.', 'evoklima-00-groups' ) );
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
		$new_key = $cart->generate_cart_id( $item['product_id'], $item['variation_id'], $item['variation'], $cart_item_data );
		$destination = $new_key !== $key ? ( $items[ $new_key ] ?? null ) : null;
		$new_quantity = $quantity + ( $destination['quantity'] ?? 0 );
		$previous_quantity = wc_stock_amount( $item['quantity'] );
		$item = self::set_cart_product( $item );

		$quantity_limits = new Automattic\WooCommerce\StoreApi\Utilities\QuantityLimits();
		if ( $quantity !== $previous_quantity && ! $quantity_limits->get_cart_item_quantity_limits( $items[ $key ] )['editable'] ) {
			return new WP_Error( 'ek00_readonly_quantity', __( 'La quantità di questo prodotto non può essere modificata.', 'evoklima-00-groups' ) );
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
				return new WP_Error( 'ek00_insufficient_stock', __( 'La quantità richiesta non è disponibile.', 'evoklima-00-groups' ) );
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

	private static function selector_label( $option ) {
		$surcharge = wp_specialchars_decode( wp_strip_all_tags( wc_price( $option['surcharge'], array( 'in_span' => false ) ) ), ENT_QUOTES );
		return self::label( $option ) . ' (+' . $surcharge . '/cad.)';
	}

	public static function cart_selector_options( $item ) {
		$options = self::options_for( $item['data'] );
		if ( ! $options && empty( $item[ self::FIELD ] ) ) {
			return array();
		}
		$choices = array( array( 'code' => '', 'label' => __( 'Senza confezione', 'evoklima-00-groups' ) ) );
		foreach ( $options as $option ) {
			$choices[] = array( 'code' => $option['code'], 'label' => self::selector_label( $option ) );
		}
		return $choices;
	}

	public static function cart_packaging_label( $item ) {
		if ( '' === ( $item[ self::FIELD ] ?? '' ) ) {
			return self::options_for( $item['data'] ) ? __( 'Senza confezione', 'evoklima-00-groups' ) : '';
		}
		$option = self::cart_option( $item );
		return $option ? self::label( $option ) : $item[ self::FIELD ] . ' – ' . __( 'Non disponibile', 'evoklima-00-groups' );
	}

	public static function display_cart_packaging( $data, $item ) {
		$label = self::cart_packaging_label( $item );
		if ( '' !== $label ) {
			$data[] = array(
				'key' => __( 'Confezione', 'evoklima-00-groups' ),
				'value' => $label,
			);
		}
		return $data;
	}

	public static function check_cart() {
		foreach ( WC()->cart->get_cart() as $item ) {
			$code = $item[ self::FIELD ] ?? '';
			if ( '' !== $code && ! self::cart_option( $item ) ) {
				/* translators: %s: product name. */
				$message = sprintf( __( 'La confezione di “%s” non è disponibile. Rimuovi la riga e aggiungi di nuovo il prodotto.', 'evoklima-00-groups' ), $item['data']->get_name() );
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
		$option = self::cart_option( $cart_item );
		if ( ! $option ) {
			return;
		}
		$item->add_meta_data( self::ORDER_CODE, $option['code'], true );
		$item->add_meta_data( self::ORDER_UNIT_SURCHARGE, $option['surcharge'], true );
	}

	public static function hide_order_packaging_meta( $keys ) {
		return array_merge( $keys, array( self::ORDER_CODE, self::ORDER_UNIT_SURCHARGE ) );
	}

	public static function redirect_group_form( $url ) {
		if ( $url || empty( $_POST['ek00_group_form'] ) || 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			return $url;
		}
		return wp_validate_redirect( wp_get_raw_referer() ?: wc_get_cart_url(), wc_get_cart_url() );
	}

	public static function option_product_url( $url, $product ) {
		return self::options_for( $product ) ? $product->get_permalink() : $url;
	}

	public static function option_product_text( $text, $product ) {
		return self::options_for( $product ) && $product->is_in_stock() ? __( 'Scegli confezione', 'evoklima-00-groups' ) : $text;
	}

	public static function option_product_supports( $supported, $feature, $product ) {
		return 'ajax_add_to_cart' === $feature && self::options_for( $product ) ? false : $supported;
	}

	public static function standalone_selector() {
		global $product;
		$options = self::options_for( $product );
		if ( $options ) {
			$id = wp_unique_id( 'ek00-confezione-' );
			echo '<p class="ek00-standalone-confezione"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Confezione', 'evoklima-00-groups' ) . '</label> ';
			self::render_selector( $options, $id );
			echo '</p>';
		}
	}

	public static function render_selector( $options, $id, $form_id = '' ) {
		?>
		<select name="<?php echo esc_attr( self::FIELD ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php if ( $form_id ) : ?>form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'Confezione', 'evoklima-00-groups' ); ?>">
			<option value="" selected><?php esc_html_e( 'Senza confezione', 'evoklima-00-groups' ); ?></option>
			<?php foreach ( $options as $option ) : ?>
				<option value="<?php echo esc_attr( $option['code'] ); ?>" data-description="<?php echo esc_attr( $option['description'] ); ?>"><?php echo esc_html( self::selector_label( $option ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	public static function total_html( $product, $quantity, $option = null ) {
		$price = (float) $product->get_price() + (float) ( $option['surcharge'] ?? 0 );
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
		wp_send_json_success( array( 'total' => wp_kses_post( self::total_html( $product, $quantity, $options[ $code ] ?? null ) ) ) );
	}
}
