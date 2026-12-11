<?php
/** Boxes available for each product from Danea Libero 2. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bricosat_Boxes {
	public const OPTION = 'ek00_boxes';

	public static function options_for( $product ) {
		return Evoklima_Packaging::catalog_options_for( $product, self::OPTION, 'meta_easyfatt_libero_2' );
	}
}
