<?php
/** Boxes available for each product from Danea Libero 2. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bricosat_Boxes {
	public const OPTION = 'ek00_boxes';
	public const FIELD = 'ek00_box_code';
	public const ORDER_CODE = '_ek00_box_code';
	public const PACK_SIZE = 'ek00_pack_size';
	public const BOX_UNITS = 'ek00_box_units';
	public const PACKS_PER_BOX = 'ek00_packs_per_box';
	public const BOX_COUNT = 'ek00_box_count';

	public static function options_for( $product ) {
		return Evoklima_Packaging::catalog_options_for( $product, self::OPTION, 'meta_easyfatt_libero_2' );
	}

	public static function requires_box( array $options ) {
		foreach ( $options as $box ) {
			if ( empty( $box['fixed_quantity'] ) ) {
				return false;
			}
		}
		return ! empty( $options );
	}

	public static function init() {
		add_filter( 'woocommerce_store_api_product_quantity_multiple_of', array( __CLASS__, 'quantity_step' ), 10, 3 );
		add_filter( 'woocommerce_store_api_cart_item_quantity_validation', array( __CLASS__, 'validate_store_quantity' ), 10, 4 );
		add_filter( 'woocommerce_update_cart_validation', array( __CLASS__, 'validate_classic_quantity' ), 10, 4 );
		add_filter( 'woocommerce_cart_item_quantity', array( __CLASS__, 'classic_quantity_input' ), 10, 3 );
	}

	public static function from_request( $product, ?array $packaging, array $request, $quantity ) {
		$submitted = $request[ self::FIELD ] ?? '';
		$code = Evoklima_Packaging::code( $submitted );
		$pack_size = $packaging ? self::positive_int( $request[ self::PACK_SIZE ] ?? 1 ) : 1;
		if ( ! is_string( $submitted ) || ! $pack_size ) {
			return self::quantity_error();
		}

		$pack_error = self::pack_capacity_error( $packaging, $pack_size );
		if ( $pack_error ) {
			return $pack_error;
		}

		$configuration = $pack_size > 1 ? array( self::PACK_SIZE => $pack_size ) : array();
		if ( '' !== $code ) {
			$box = self::options_for( $product )[ $code ] ?? null;
			$packs = self::positive_int( $request[ self::PACKS_PER_BOX ] ?? null );
			$count = self::positive_int( $request[ self::BOX_COUNT ] ?? null );
			if ( ! $box ) {
				return self::box_error();
			}
			if ( ! $packs || ! $count ) {
				return self::quantity_error();
			}
			if ( $packs > intdiv( (int) $box['capacity'], $pack_size ) ) {
				return self::capacity_error();
			}
			$box_units = $packs * $pack_size;
			if ( ! empty( $box['fixed_quantity'] ) && $box_units !== (int) $box['capacity'] ) {
				return self::fixed_quantity_error( $box );
			}
			$pieces = self::positive_int( $quantity );
			if ( ! $pieces || 0 !== $pieces % $box_units || $count !== intdiv( $pieces, $box_units ) ) {
				return self::quantity_error();
			}
			$configuration += array( self::FIELD => $code, self::BOX_UNITS => $box_units );
		} else {
			if ( self::requires_box( self::options_for( $product ) ) ) {
				return self::box_required_error();
			}
			if ( $configuration && ! self::has_complete_groups( $quantity, $pack_size ) ) {
				return self::quantity_error();
			}
		}
		return $configuration;
	}

	private static function positive_int( $value ) {
		return filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) ?: 0;
	}

	private static function has_complete_groups( $quantity, $size ) {
		$pieces = self::positive_int( $quantity );
		return $pieces && 0 === $pieces % $size;
	}

	public static function pack_capacity_message( array $packaging ) {
		/* translators: 1: packaging code, 2: maximum pieces per pack. */
		return sprintf( __( 'La confezione %1$s può contenere al massimo %2$d pezzi.', 'bricosat-group' ), $packaging['code'], $packaging['capacity'] );
	}

	private static function pack_capacity_error( ?array $packaging, $pack_size ) {
		$capacity = $packaging['capacity'] ?? 0;
		return $capacity > 0 && $pack_size > $capacity
			? new WP_Error( 'ek00_pack_capacity', self::pack_capacity_message( $packaging ) )
			: null;
	}

	private static function capacity_error() {
		return new WP_Error( 'ek00_box_capacity', __( 'La configurazione supera la capacità del box. Controlla i pezzi per confezione e le confezioni per box.', 'bricosat-group' ) );
	}

	private static function fixed_quantity_error( array $box ) {
		/* translators: 1: box code, 2: fixed number of pieces per box. */
		return new WP_Error( 'ek00_box_fixed_quantity', sprintf( __( 'Il box %1$s deve contenere esattamente %2$d pezzi.', 'bricosat-group' ), $box['code'], $box['capacity'] ) );
	}

	private static function box_error() {
		return new WP_Error( 'ek00_box_unavailable', __( 'Il box selezionato non è disponibile per questo prodotto.', 'bricosat-group' ) );
	}

	private static function box_required_error() {
		return new WP_Error( 'ek00_box_required', __( 'Questo prodotto è venduto in box a quantità fissa. Seleziona un box disponibile.', 'bricosat-group' ) );
	}

	private static function quantity_error() {
		return new WP_Error( 'ek00_box_quantity', __( 'Inserisci una quantità intera compatibile con le confezioni o i box scelti.', 'bricosat-group' ) );
	}

	public static function cart_identity( array $data ) {
		if ( ! isset( $data[ self::PACK_SIZE ] ) && ! isset( $data[ self::BOX_UNITS ] ) ) {
			return $data;
		}
		$configuration = array();
		foreach ( array( Evoklima_Packaging::FIELD, self::PACK_SIZE, self::FIELD, self::BOX_UNITS ) as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$configuration[ $key ] = $data[ $key ];
				unset( $data[ $key ] );
			}
		}
		return $data + $configuration;
	}

	public static function box_for( array $item ) {
		return empty( $item[ self::FIELD ] ) ? null : ( self::options_for( $item['data'] )[ $item[ self::FIELD ] ] ?? null );
	}

	public static function order_code( $item ) {
		$code = $item->get_meta( self::ORDER_CODE );
		if ( is_string( $code ) && '' !== $code ) {
			return $code;
		}

		// Earlier boxed orders stored the code only in the saved display label.
		$label = $item->get_meta( 'Box' );
		return is_string( $label ) && preg_match( '/^\d+\s+×\s+([A-Z0-9][A-Z0-9_-]{0,31})\s+·/u', $label, $matches ) ? $matches[1] : '';
	}

	public static function unit_surcharge( $packaging, $box, array $configuration ) {
		return (float) ( $packaging['surcharge'] ?? 0 ) / ( $configuration[ self::PACK_SIZE ] ?? 1 )
			+ (float) ( $box['price'] ?? 0 ) / ( $configuration[ self::BOX_UNITS ] ?? 1 );
	}

	public static function validate_item( array $item, $quantity ) {
		$pack_size = $item[ self::PACK_SIZE ] ?? 1;
		$pack_error = self::pack_capacity_error( Evoklima_Packaging::cart_option( $item ), $pack_size );
		if ( $pack_error ) {
			return $pack_error;
		}
		$box_units = $item[ self::BOX_UNITS ] ?? 0;
		if ( ! empty( $item[ self::FIELD ] ) ) {
			$box = self::box_for( $item );
			if ( ! $box ) {
				return self::box_error();
			}
			if ( ! empty( $box['fixed_quantity'] ) && (int) $box_units !== (int) $box['capacity'] ) {
				return self::fixed_quantity_error( $box );
			}
			if ( ! $box_units || $box_units > $box['capacity'] || 0 !== $box_units % $pack_size ) {
				return self::capacity_error();
			}
		} elseif ( self::requires_box( self::options_for( $item['data'] ) ) ) {
			return self::box_required_error();
		}
		$step = $box_units ?: $pack_size;
		return ( $box_units || $step > 1 ) && ! self::has_complete_groups( $quantity, $step ) ? self::quantity_error() : true;
	}

	public static function quantity_step( $default, $product, $item ) {
		return $item[ self::BOX_UNITS ] ?? $item[ self::PACK_SIZE ] ?? $default;
	}

	public static function validate_store_quantity( $valid, $quantity, $product, $item ) {
		return is_wp_error( $valid ) ? $valid : self::validate_item( $item, $quantity );
	}

	public static function validate_classic_quantity( $valid, $key, $item, $quantity ) {
		if ( ! $valid || $quantity <= 0 ) {
			return $valid;
		}
		$result = self::validate_item( $item, $quantity );
		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			return false;
		}
		return true;
	}

	public static function classic_quantity_input( $html, $key, $item ) {
		$step = self::quantity_step( 1, $item['data'], $item );
		if ( $step <= 1 ) {
			return $html;
		}
		$product = $item['data'];
		return woocommerce_quantity_input(
			array(
				'input_name' => "cart[{$key}][qty]",
				'input_value' => $item['quantity'],
				'min_value' => 0,
				'max_value' => $product->get_max_purchase_quantity(),
				'step' => $step,
				'product_name' => $product->get_name(),
			),
			$product,
			false
		);
	}

	public static function details( array $item ) {
		$details = array();
		$pack_size = $item[ self::PACK_SIZE ] ?? 1;
		$box_units = $item[ self::BOX_UNITS ] ?? 0;
		if ( ! empty( $item[ Evoklima_Packaging::FIELD ] ) && ( $pack_size > 1 || $box_units ) ) {
			/* translators: 1: bags, 2: pieces per bag. */
			$details[ __( 'Composizione', 'bricosat-group' ) ] = sprintf( __( '%1$d confezioni × %2$d pz', 'bricosat-group' ), intdiv( (int) $item['quantity'], $pack_size ), $pack_size );
		}
		if ( $box_units ) {
			$box = self::box_for( $item );
			/* translators: 1: number of boxes, 2: box code, 3: pieces per box. */
			$details[ __( 'Box', 'bricosat-group' ) ] = sprintf( __( '%1$d × %2$s · %3$d pz per box', 'bricosat-group' ), intdiv( (int) $item['quantity'], $box_units ), $box['code'] ?? $item[ self::FIELD ], $box_units );
		}
		return $details;
	}
}
