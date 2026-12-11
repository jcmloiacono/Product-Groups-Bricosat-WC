<?php
/** Adds saved packaging and boxes to the Raneri Danea order XML. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bricosat_Danea_Export {
	private const PACKAGING_CODE = 'bricosat_packaging_code';
	private const BOX_CODE = 'bricosat_box_code';

	public static function init() {
		add_filter( 'raneri_danea_export_orders', array( __CLASS__, 'add_packaging_codes' ), 0 );
		add_action( 'raneri_danea_export_orders_end_of_row', array( __CLASS__, 'print_row_notes' ) );
	}

	public static function add_packaging_codes( $orders ) {
		foreach ( $orders as $index => $document ) {
			$rows = $document['order_items'] ?? array();
			if ( ! $rows ) {
				continue;
			}

			$order = wc_get_order( $document['order_id'] );
			if ( ! $order ) {
				continue;
			}

			// Raneri builds one row per WooCommerce line item in the same order, including repeated SKUs.
			$items = array_values( $order->get_items() );
			if ( count( $rows ) !== count( $items ) ) {
				continue;
			}

			foreach ( $items as $position => $item ) {
				$row = $rows[ $position ] ?? array();
				if ( ( $row['name'] ?? null ) !== $item->get_name() || (string) ( $row['quantity'] ?? '' ) !== (string) $item->get_quantity() ) {
					continue;
				}

				$code = $item->get_meta( Evoklima_Packaging::ORDER_CODE );
				if ( is_string( $code ) && '' !== $code ) {
					$orders[ $index ]['order_items'][ $position ][ self::PACKAGING_CODE ] = $code;
				}
				$box = Bricosat_Boxes::order_code( $item );
				if ( '' !== $box ) {
					$orders[ $index ]['order_items'][ $position ][ self::BOX_CODE ] = $box;
				}
			}
		}

		return $orders;
	}

	public static function print_row_notes( $row ) {
		$code = $row[ self::PACKAGING_CODE ] ?? '';
		$box = $row[ self::BOX_CODE ] ?? '';
		$sku = $row['product_sku'] ?? '';
		if ( '' === $sku || ( '' === $code && '' === $box ) ) {
			return;
		}

		$note = ( '' === $code ? '' : $code . '-' ) . $sku;
		$note .= '' === $box ? 'XPz' . $row['quantity'] : 'Pz' . $row['quantity'] . 'Box' . $box;
		echo '<Notes>' . htmlspecialchars( $note, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8' ) . '</Notes>';
	}
}
