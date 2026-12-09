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

	public static function enqueue_script() {
		wp_enqueue_script( 'ek00-packaging-admin', plugins_url( 'packaging-admin.js', __FILE__ ), array(), '1.3.0', true );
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
		?>
		<div class="wrap">
			<h1>Confezioni Danea</h1>
			<p>Usa gli stessi codici di <strong>Libero 1</strong> in Danea. Per un articolo con più confezioni, separa i codici con un punto e virgola, ad esempio <code>BC1;BC2;B1</code>.</p>
			<p>Il supplemento viene aggiunto a ogni unità, con la stessa impostazione fiscale del prezzo del prodotto.</p>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( Evoklima_Packaging::OPTION ); ?>
				<input type="hidden" name="<?php echo esc_attr( Evoklima_Packaging::OPTION ); ?>[_empty]" value="">
				<table class="widefat striped" id="ek00-packaging-settings">
					<thead><tr><th scope="col">Codice</th><th scope="col">Descrizione</th><th scope="col">Supplemento unitario (<?php echo esc_html( get_woocommerce_currency() ); ?>)</th><th scope="col"><span class="screen-reader-text">Azioni</span></th></tr></thead>
					<tbody data-next="<?php echo esc_attr( count( $rows ) ); ?>">
						<?php foreach ( $rows as $index => $row ) { self::row( $index, $row ); } ?>
					</tbody>
				</table>
				<template id="ek00-packaging-row"><?php self::row( '__index__', array() ); ?></template>
				<p><button type="button" class="button" id="ek00-add-packaging">Aggiungi confezione</button></p>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private static function row( $index, $row ) {
		$name = Evoklima_Packaging::OPTION . '[' . $index . ']';
		$surcharge = isset( $row['surcharge'] ) ? wc_format_localized_decimal( $row['surcharge'] ) : '';
		?>
		<tr>
			<td><input type="text" name="<?php echo esc_attr( $name . '[code]' ); ?>" value="<?php echo esc_attr( $row['code'] ?? '' ); ?>" maxlength="32" aria-label="Codice" placeholder="BC1"></td>
			<td><input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[description]' ); ?>" value="<?php echo esc_attr( $row['description'] ?? '' ); ?>" aria-label="Descrizione"></td>
			<td><input type="text" inputmode="decimal" name="<?php echo esc_attr( $name . '[surcharge]' ); ?>" value="<?php echo esc_attr( $surcharge ); ?>" aria-label="Supplemento unitario" placeholder="0,50"></td>
			<td><button type="button" class="button-link-delete" data-remove-packaging>Rimuovi</button></td>
		</tr>
		<?php
	}
}
