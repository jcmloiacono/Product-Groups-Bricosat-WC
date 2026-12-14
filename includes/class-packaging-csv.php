<?php
/** CSV reader for the Danea packaging and box catalogs. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bricosat_Packaging_Csv {
	private const COLUMNS = array(
		'codice' => 'code',
		'descrizione' => 'description',
		'misura' => 'size',
		'supplemento' => 'surcharge',
		'capacita' => 'capacity',
		'prezzo' => 'price',
		'immagine_id' => 'image_id',
	);

	public static function read( $stream, $is_box ) {
		if ( "\xEF\xBB\xBF" !== fread( $stream, 3 ) ) {
			rewind( $stream );
		}
		$start = ftell( $stream );
		$required = $is_box ? array( 'code', 'description', 'capacity', 'price' ) : array( 'code', 'description', 'surcharge' );
		$allowed = array_merge( $required, array( 'size', 'image_id' ) );
		foreach ( array( ';', ',', "\t" ) as $delimiter ) {
			fseek( $stream, $start );
			$headers = fgetcsv( $stream, 0, $delimiter, '"', '' );
			if ( ! $headers || count( $headers ) < count( $required ) ) {
				continue;
			}
			$headers = array_map( static function ( $header ) {
				$header = strtolower( remove_accents( trim( $header ) ) );
				return self::COLUMNS[ $header ] ?? $header;
			}, $headers );
			if ( ! array_diff( $required, $headers ) && ! array_diff( $headers, $allowed ) && count( $headers ) === count( array_unique( $headers ) ) ) {
				break;
			}
			$headers = false;
		}
		if ( ! $headers || count( $headers ) < count( $required ) ) {
			return new WP_Error( 'ek00_csv_headers', __( 'Le intestazioni non corrispondono al catalogo selezionato. Usa il modello CSV corrispondente.', 'bricosat-group' ) );
		}

		$records = array();
		$number = 1;
		while ( false !== ( $fields = fgetcsv( $stream, 0, $delimiter, '"', '' ) ) ) {
			++$number;
			if ( array( null ) === $fields || array( '' ) === array_map( 'trim', $fields ) ) {
				continue;
			}
			if ( count( $fields ) !== count( $headers ) || 1 !== preg_match( '//u', implode( '', $fields ) ) ) {
				return self::record_error( $number, __( 'Controlla il numero di colonne, le virgolette e la codifica UTF-8.', 'bricosat-group' ) );
			}
			$records[ $number ] = array_combine( $headers, $fields );
		}

		return $records ?: new WP_Error( 'ek00_csv_empty', __( 'Il file CSV non contiene voci da importare.', 'bricosat-group' ) );
	}

	public static function record_error( $number, $message ) {
		/* translators: 1: CSV record number, 2: validation error. */
		return new WP_Error( 'ek00_csv_record', sprintf( __( 'Riga CSV %1$d — %2$s', 'bricosat-group' ), $number, $message ) );
	}
}
