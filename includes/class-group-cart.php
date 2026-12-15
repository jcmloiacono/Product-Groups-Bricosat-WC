<?php
/** Session cart endpoints for grouped products. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_Group_Cart {
	private const PACKAGING_NONCE_ACTION = 'woocommerce_ek00_change_packaging';

	public static function init() {
		add_action( 'wc_ajax_ek00_update_cart_packaging', array( __CLASS__, 'update_cart_packaging' ) );
		add_action( 'wc_ajax_ek00_group_cart', array( __CLASS__, 'send_group_cart' ) );
	}

	public static function update_cart_packaging() {
		nocache_headers();
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_send_json_error( null, 405 );
		}
		$nonce = $_POST['nonce'] ?? '';
		$cart = WC()->cart;
		if ( ! $cart || ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), self::PACKAGING_NONCE_ACTION ) ) {
			wp_send_json_error( null, 403 );
		}

		$key = $_POST['key'] ?? null;
		$packaging = $_POST['packaging'] ?? null;
		$quantity = $_POST['quantity'] ?? null;
		$previous_quantity = $_POST['previous_quantity'] ?? null;
		if ( ! is_string( $key ) || ! is_string( $packaging ) || ! is_numeric( $quantity ) || ! is_finite( (float) $quantity ) || ! is_numeric( $previous_quantity ) || wc_stock_amount( $quantity ) <= 0 ) {
			wp_send_json_error( null, 400 );
		}
		$items = $cart->get_cart();
		if ( ! isset( $items[ $key ] ) || ! Evoklima_00_Product_Groups::cart_group_id( $items[ $key ]['product_id'] ) || (float) $previous_quantity !== (float) $items[ $key ]['quantity'] ) {
			wp_send_json_error( array( 'message' => __( 'La riga è cambiata. Controlla il carrello e riprova.', 'bricosat-group' ) ), 409 );
		}
		$result = Evoklima_Packaging::change_cart_packaging( $cart, $items, $key, Evoklima_Packaging::code( wp_unslash( $packaging ) ), wc_stock_amount( $quantity ) );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => wp_specialchars_decode( wp_strip_all_tags( $result->get_error_message() ), ENT_QUOTES ) ), 400 );
		}
		wp_send_json_success( $result );
	}

	public static function send_group_cart() {
		nocache_headers();
		$cart = WC()->cart;
		$items = $cart ? $cart->get_cart() : array();
		$groups = array();
		if ( $items ) {
			$quantity_limits = new Automattic\WooCommerce\StoreApi\Utilities\QuantityLimits();
			$include_tax = $cart->display_prices_including_tax();
			$decimals = wc_get_price_decimals();
			foreach ( $items as $key => $item ) {
				$product = $item['data'];
				$parent_id = Evoklima_00_Product_Groups::cart_group_id( $item['product_id'] );
				if ( ! $parent_id ) {
					continue;
				}
				$subtotal = round( $item['line_subtotal'] + ( $include_tax ? $item['line_subtotal_tax'] : 0 ), $decimals );
				$groups[ $parent_id ]['total'] = ( $groups[ $parent_id ]['total'] ?? 0 ) + $subtotal;
				$groups[ $parent_id ]['items'][] = array(
					'key'              => $key,
					'sku'              => $product->get_sku() ?: $product->get_name(),
					'name'             => $product->get_name(),
					'packaging'        => Evoklima_Packaging::cart_packaging_label( $item ) ?: __( 'Senza confezione', 'bricosat-group' ),
					'packagingCode'    => $item[ Evoklima_Packaging::FIELD ] ?? '',
					'packagingOptions' => Evoklima_Packaging::cart_selector_options( $item ),
					'packingDetails'   => implode( ' · ', Bricosat_Boxes::details( $item ) ),
					'quantity'         => wc_stock_amount( $item['quantity'] ),
					'subtotal'         => wp_kses_post( wc_price( $subtotal ) ),
					'limits'           => $quantity_limits->get_cart_item_quantity_limits( $item ),
				);
			}
			foreach ( $groups as $parent_id => $group ) {
				$groups[ $parent_id ]['total'] = wp_kses_post( wc_price( $group['total'] ) );
			}
		}
		wp_send_json_success(
			array(
				'groups'     => $groups,
				'emptyTotal' => wp_kses_post( wc_price( 0 ) ),
				'nonces'     => $groups ? array(
					'cart'      => wp_create_nonce( 'wc_store_api' ),
					'rest'      => wp_create_nonce( 'wp_rest' ),
					'packaging' => wp_create_nonce( self::PACKAGING_NONCE_ACTION ),
				) : null,
			)
		);
	}
}
