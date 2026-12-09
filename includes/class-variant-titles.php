<?php
/** Descriptive titles for the storefront and WooCommerce order lines. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_Variant_Titles {
	private const GOMITO_TITLE = 'Gomito Ottone Giallo MF';
	// Danea uses a shared title for this family and encodes the nominal size in the SKU.
	private const GOMITO_SIZES = array(
		'GG1MF'      => '1',
		'GG1\\4MF'   => '1/4',
		'GG3\\8MF'   => '3/8',
		'GG1\\2MF'   => '1/2',
		'GG3\\4MF'   => '3/4',
		'GG11\\4MF'  => '1 1/4',
		'GG11\\2MF'  => '1 1/2',
		'GG2MF'      => '2',
	);

	public static function init() {
		add_filter( 'woocommerce_order_item_name', array( __CLASS__, 'display_order_item_title' ), 5, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( __CLASS__, 'update_checkout_order_titles' ) );
	}

	private static function title_with_size( $title, $sku ) {
		$size = self::GOMITO_SIZES[ $sku ] ?? '';
		return self::GOMITO_TITLE === $title && '' !== $size ? $title . ' ' . $size . '″' : $title;
	}

	public static function product_title( $product ) {
		return self::title_with_size( $product->get_name(), $product->get_sku() );
	}

	private static function order_item_title( $item, $title ) {
		if ( self::GOMITO_TITLE !== $title || ! $item instanceof WC_Order_Item_Product ) {
			return $title;
		}
		$product = $item->get_product();
		return $product ? self::title_with_size( $title, $product->get_sku() ) : $title;
	}

	public static function display_order_item_title( $display_name, $item ) {
		$stored_name = $item->get_name( 'edit' );
		$name = self::order_item_title( $item, $stored_name );
		return $name === $stored_name ? $display_name : str_replace( $stored_name, $name, $display_name );
	}

	public static function update_checkout_order_titles( $order ) {
		// WooCommerce can reuse a draft or pending order without creating its line items again.
		foreach ( $order->get_items() as $item ) {
			$stored_name = $item->get_name( 'edit' );
			$name = self::order_item_title( $item, $stored_name );
			if ( $name !== $stored_name ) {
				$item->set_name( $name );
			}
		}
	}
}
