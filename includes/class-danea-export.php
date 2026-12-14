<?php
/** Adds saved packaging and boxes to Easyfatt order rows. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bricosat_Danea_Export {
	private const PACKAGING_CODE = 'bricosat_packaging_code';
	private const BOX_CODE = 'bricosat_box_code';

	public static function init() {
		add_filter( 'easyfatt_sync_order_row_notes', array( __CLASS__, 'add_row_note' ), 10, 3 );
		add_filter( 'bricosat_easyfatt_order_row_notes', array( __CLASS__, 'add_row_note' ), 10, 3 );
		add_filter( 'easyfatt_sync_request_operation', static function ( $operation ) {
			return '' === $operation ? \EasyfattSync\Connector::query( 'bricosat_easyfatt' ) : $operation;
		} );
		add_action( 'admin_menu', array( __CLASS__, 'redirect_legacy_settings' ) );
		add_filter( 'raneri_danea_export_orders', array( __CLASS__, 'add_packaging_codes' ), 0 );
		add_action( 'raneri_danea_export_orders_end_of_row', array( __CLASS__, 'print_row_notes' ) );
	}

	public static function redirect_legacy_settings(): void {
		global $pagenow;

		if ( 'admin.php' !== $pagenow || ! class_exists( \EasyfattSync\Connector::class ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( 'bricosat-easyfatt' !== \EasyfattSync\Connector::query( 'page' ) ) {
			return;
		}

		$args = array( 'page' => 'easyfatt-sync' );
		$tab = sanitize_key( \EasyfattSync\Connector::query( 'tab' ) );
		if ( '' !== $tab ) {
			$args['tab'] = $tab;
		}
		if ( wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) ) ) {
			exit;
		}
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
		$note = self::format_row_note( $row['product_sku'] ?? '', $row['quantity'] ?? '', $row[ self::PACKAGING_CODE ] ?? '', $row[ self::BOX_CODE ] ?? '' );
		if ( '' !== $note ) {
			echo '<Notes>' . htmlspecialchars( $note, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8' ) . '</Notes>';
		}
	}

	public static function add_row_note( string $notes, WC_Order_Item_Product $item, string $sku ): string {
		$code = $item->get_meta( Evoklima_Packaging::ORDER_CODE );
		$note = self::format_row_note( $sku, $item->get_quantity(), is_string( $code ) ? $code : '', Bricosat_Boxes::order_code( $item ) );
		if ( '' === $note ) {
			return $notes;
		}
		return '' === $notes ? $note : $notes . "\n" . $note;
	}

	private static function format_row_note( $sku, $quantity, $code, $box ): string {
		if ( '' === $sku || ( '' === $code && '' === $box ) ) {
			return '';
		}

		$note = ( '' === $code ? '' : $code . '-' ) . $sku;
		return $note . ( '' === $box ? 'XPz' . $quantity : 'Pz' . $quantity . 'Box' . $box );
	}
}
