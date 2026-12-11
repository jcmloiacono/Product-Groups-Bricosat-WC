<?php
/** WooCommerce administration for Danea packaging codes. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_Packaging_Admin {
	const PAGE = 'ek00-confezioni';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_option' ) );
		add_filter( 'option_page_capability_' . Evoklima_Packaging::OPTION, static function () {
			return 'manage_woocommerce';
		} );
	}

	public static function add_menu() {
		$page = add_submenu_page( 'woocommerce', 'Confezioni Danea', 'Confezioni Danea', 'manage_woocommerce', self::PAGE, array( __CLASS__, 'render' ) );
		if ( $page ) {
			add_action( 'admin_print_styles-' . $page, array( __CLASS__, 'enqueue_style' ) );
			add_action( 'admin_print_scripts-' . $page, array( __CLASS__, 'enqueue_script' ) );
		}
	}

	public static function register_option() {
		register_setting(
			Evoklima_Packaging::OPTION,
			Evoklima_Packaging::OPTION,
			array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => array() )
		);
	}

	public static function enqueue_style() {
		wp_enqueue_style( 'ek00-packaging-admin', plugins_url( 'assets/css/packaging-admin.css', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION );
	}

	public static function enqueue_script() {
		wp_enqueue_script( 'ek00-packaging-admin', plugins_url( 'assets/js/packaging-admin.js', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION, true );
	}

	public static function sanitize( $submitted ) {
		$catalog = array();
		foreach ( (array) $submitted as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$code = Evoklima_Packaging::code( $row['code'] ?? '' );
			$description = sanitize_text_field( $row['description'] ?? '' );
			$surcharge = is_scalar( $row['surcharge'] ?? null ) ? trim( (string) $row['surcharge'] ) : '';
			if ( '' === $code && '' === $description && '' === $surcharge ) {
				continue;
			}
			if ( ! preg_match( '/^[A-Z0-9][A-Z0-9_-]{0,31}$/D', $code ) || '' === $description || ! preg_match( '/^\d+(?:[.,]\d+)?$/D', $surcharge ) || ! is_finite( (float) str_replace( ',', '.', $surcharge ) ) ) {
				add_settings_error( Evoklima_Packaging::OPTION, 'ek00_invalid_row', 'Ogni confezione richiede un codice, una descrizione e un importo non negativo, ad esempio 0,50.' );
				return get_option( Evoklima_Packaging::OPTION, array() );
			}
			if ( isset( $catalog[ $code ] ) ) {
				add_settings_error( Evoklima_Packaging::OPTION, 'ek00_duplicate_code', sprintf( 'Il codice %s è presente più di una volta.', $code ) );
				return get_option( Evoklima_Packaging::OPTION, array() );
			}
			$catalog[ $code ] = array(
				'code' => $code,
				'description' => $description,
				'surcharge' => wc_format_decimal( str_replace( ',', '.', $surcharge ), wc_get_price_decimals() ),
			);
		}
		return $catalog;
	}

	public static function render() {
		$rows = array_values( (array) get_option( Evoklima_Packaging::OPTION, array() ) );
		require dirname( __DIR__ ) . '/templates/admin/packaging-settings.php';
	}

	private static function row( $index, $row ) {
		$name = Evoklima_Packaging::OPTION . '[' . $index . ']';
		$surcharge = isset( $row['surcharge'] ) ? wc_format_localized_decimal( $row['surcharge'] ) : '';
		require dirname( __DIR__ ) . '/templates/admin/packaging-row.php';
	}
}
