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
		foreach ( array( Evoklima_Packaging::OPTION, Bricosat_Boxes::OPTION ) as $option ) {
			add_filter( 'option_page_capability_' . $option, static function () {
				return 'manage_woocommerce';
			} );
		}
	}

	public static function add_menu() {
		$page = add_submenu_page( 'woocommerce', 'Confezioni Danea', 'Confezioni Danea', 'manage_woocommerce', self::PAGE, array( __CLASS__, 'render' ) );
		if ( $page ) {
			add_action( 'admin_enqueue_scripts', static function ( $hook_suffix ) use ( $page ) {
				if ( $page === $hook_suffix ) {
					self::enqueue_assets();
				}
			} );
		}
	}

	public static function register_option() {
		register_setting(
			Evoklima_Packaging::OPTION,
			Evoklima_Packaging::OPTION,
			array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => array() )
		);
		register_setting(
			Bricosat_Boxes::OPTION,
			Bricosat_Boxes::OPTION,
			array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_boxes' ), 'default' => array() )
		);
	}

	public static function enqueue_assets() {
		$dependencies = array();
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
			$dependencies[] = 'media-editor';
		}
		wp_enqueue_style( 'ek00-packaging-admin', plugins_url( 'assets/css/packaging-admin.css', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION );
		wp_enqueue_script( 'ek00-packaging-admin', plugins_url( 'assets/js/packaging-admin.js', BRICOSAT_PRODUCT_GROUPS_FILE ), $dependencies, BRICOSAT_PRODUCT_GROUPS_VERSION, true );
	}

	public static function sanitize( $submitted ) {
		return self::sanitize_catalog( $submitted, Evoklima_Packaging::OPTION );
	}

	public static function sanitize_boxes( $submitted ) {
		return self::sanitize_catalog( $submitted, Bricosat_Boxes::OPTION );
	}

	private static function sanitize_catalog( $submitted, $option ) {
		$catalog = array();
		$existing = (array) get_option( $option, array() );
		$can_select_image = current_user_can( 'upload_files' );
		$is_box = Bricosat_Boxes::OPTION === $option;
		$price_key = $is_box ? 'price' : 'surcharge';
		foreach ( (array) $submitted as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$code = Evoklima_Packaging::code( $row['code'] ?? '' );
			$description = sanitize_text_field( $row['description'] ?? '' );
			$size = sanitize_text_field( $row['size'] ?? ( $existing[ $code ]['size'] ?? '' ) );
			$price = is_scalar( $row[ $price_key ] ?? null ) ? trim( (string) $row[ $price_key ] ) : '';
			$capacity = $is_box && is_scalar( $row['capacity'] ?? null ) ? trim( (string) $row['capacity'] ) : '';
			$image_id = $existing[ $code ]['image_id'] ?? 0;
			if ( $can_select_image && isset( $row['image_id'] ) ) {
				$image_id = filter_var( $row['image_id'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			}
			if ( '' === $code && '' === $description && '' === $size && '' === $price && '' === $capacity && ! $image_id ) {
				continue;
			}
			if ( ! preg_match( '/^[A-Z0-9][A-Z0-9_-]{0,31}$/D', $code ) || '' === $description || ! preg_match( '/^\d+(?:[.,]\d+)?$/D', $price ) || ! is_finite( (float) str_replace( ',', '.', $price ) ) ) {
				add_settings_error( $option, 'ek00_invalid_row', __( 'Ogni voce richiede un codice, una descrizione e un importo non negativo, ad esempio 0,50.', 'bricosat-group' ) );
				return $existing;
			}
			$max_units = filter_var( $capacity, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			if ( $is_box && false === $max_units ) {
				add_settings_error( $option, 'ek00_invalid_capacity', __( 'Inserisci un numero intero positivo per il massimo di prodotti per box.', 'bricosat-group' ) );
				return $existing;
			}
			if ( isset( $catalog[ $code ] ) ) {
				add_settings_error( $option, 'ek00_duplicate_code', sprintf( 'Il codice %s è presente più di una volta.', $code ) );
				return $existing;
			}
			$catalog[ $code ] = array(
				'code' => $code,
				'description' => $description,
				$price_key => wc_format_decimal( str_replace( ',', '.', $price ), wc_get_price_decimals() ),
			);
			if ( $is_box ) {
				$catalog[ $code ]['capacity'] = $max_units;
			}
			if ( '' !== $size ) {
				$catalog[ $code ]['size'] = $size;
			}
			if ( $image_id && 'attachment' === get_post_type( $image_id ) && wp_attachment_is_image( $image_id ) ) {
				$catalog[ $code ]['image_id'] = (int) $image_id;
			}
		}
		return $catalog;
	}

	public static function render() {
		$is_box = 'box' === ( $_GET['tab'] ?? '' );
		$option = $is_box ? Bricosat_Boxes::OPTION : Evoklima_Packaging::OPTION;
		$price_label = $is_box ? __( 'Prezzo per box', 'bricosat-group' ) : __( 'Supplemento per confezione', 'bricosat-group' );
		$rows = array_values( (array) get_option( $option, array() ) );
		require dirname( __DIR__ ) . '/templates/admin/packaging-settings.php';
	}

	private static function row( $index, $row, $option ) {
		$name = $option . '[' . $index . ']';
		$is_box = Bricosat_Boxes::OPTION === $option;
		$price_key = $is_box ? 'price' : 'surcharge';
		$price = isset( $row[ $price_key ] ) ? wc_format_localized_decimal( $row[ $price_key ] ) : '';
		$image_id = (int) ( $row['image_id'] ?? 0 );
		$preview = $image_id ? wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '' ) ) : '';
		require dirname( __DIR__ ) . '/templates/admin/packaging-row.php';
	}
}
