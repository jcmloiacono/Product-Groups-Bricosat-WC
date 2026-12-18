<?php
/** WooCommerce administration for Danea packaging codes. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-packaging-csv.php';

final class Evoklima_Packaging_Admin {
	const PAGE = 'ek00-confezioni';
	const SAVE_ACTION = 'ek00_save_catalog';
	const IMPORT_ACTION = 'ek00_import_catalog';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_' . self::SAVE_ACTION, array( __CLASS__, 'save' ) );
		add_action( 'admin_post_' . self::IMPORT_ACTION, array( __CLASS__, 'import_csv' ) );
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

	public static function enqueue_assets() {
		$dependencies = array();
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
			$dependencies[] = 'media-editor';
		}
		wp_enqueue_style( 'ek00-packaging-admin', plugins_url( 'assets/css/packaging-admin.css', BRICOSAT_PRODUCT_GROUPS_FILE ), array(), BRICOSAT_PRODUCT_GROUPS_VERSION );
		wp_enqueue_script( 'ek00-packaging-admin', plugins_url( 'assets/js/packaging-admin.js', BRICOSAT_PRODUCT_GROUPS_FILE ), $dependencies, BRICOSAT_PRODUCT_GROUPS_VERSION, true );
	}

	private static function submitted_catalog( $action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per modificare questi cataloghi.', 'bricosat-group' ), '', array( 'response' => 403 ) );
		}
		$catalog = $_POST['catalog'] ?? '';
		if ( ! in_array( $catalog, array( 'confezioni', 'box' ), true ) ) {
			wp_die( esc_html__( 'Catalogo non valido.', 'bricosat-group' ), '', array( 'response' => 400 ) );
		}
		check_admin_referer( $action . '_' . $catalog, '_wpnonce_' . $catalog );
		return $catalog;
	}

	private static function catalog_option( $catalog ) {
		return 'box' === $catalog ? Bricosat_Boxes::OPTION : Evoklima_Packaging::OPTION;
	}

	private static function url( $tab ) {
		$args = array( 'page' => self::PAGE );
		if ( 'confezioni' !== $tab ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	private static function revision( array $rows ) {
		return hash( 'sha256', serialize( $rows ) );
	}

	private static function change_catalog( $option, callable $change ) {
		global $wpdb;

		// Serialize imports and editor saves before reading the current option.
		$lock = 'ek00_' . md5( DB_NAME . ':' . $wpdb->options . ':' . $option );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
			return new WP_Error( 'ek00_catalog_busy', __( 'Il catalogo è occupato. Riprova tra poco.', 'bricosat-group' ) );
		}
		try {
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			wp_cache_delete( $option, 'options' );
			$existing = (array) get_option( $option, array() );
			$updated = $change( $existing );
			if ( is_wp_error( $updated ) ) {
				return $updated;
			}
			if ( $existing !== $updated && ! update_option( $option, $updated ) ) {
				return new WP_Error( 'ek00_catalog_save', __( 'Impossibile salvare il catalogo. Riprova.', 'bricosat-group' ) );
			}
			return true;
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function duplicate_error( $code ) {
		/* translators: %s: duplicate catalog code. */
		return new WP_Error( 'ek00_duplicate_code', sprintf( __( 'Il codice %s è già presente.', 'bricosat-group' ), $code ) );
	}

	private static function normalize_row( array $row, $is_box, array $existing = array(), $importing = false ) {
		$price_key = $is_box ? 'price' : 'surcharge';
		$code = Evoklima_Packaging::code( $row['code'] ?? '' );
		$description = sanitize_text_field( $row['description'] ?? '' );
		$size = sanitize_text_field( $row['size'] ?? ( $existing[ $code ]['size'] ?? '' ) );
		$price = is_scalar( $row[ $price_key ] ?? null ) ? trim( (string) $row[ $price_key ] ) : '';
		$price = str_replace( ',', '.', $price );
		if ( ! preg_match( '/^[A-Z0-9][A-Z0-9_-]{0,31}$/D', $code ) || '' === $description || ! preg_match( '/^\d+(?:\.\d+)?$/D', $price ) || ! is_finite( (float) $price ) ) {
			return new WP_Error( 'ek00_invalid_row', __( 'Ogni voce richiede un codice, una descrizione e un importo non negativo, ad esempio 0,50.', 'bricosat-group' ) );
		}
		$entry = array(
			'code' => $code,
			'description' => $description,
			$price_key => wc_format_decimal( $price, wc_get_price_decimals() ),
		);
		if ( $is_box ) {
			$fixed = $row['fixed_quantity'] ?? false;
			$fixed = is_string( $fixed ) ? strtolower( remove_accents( trim( $fixed ) ) ) : $fixed;
			$fixed = filter_var( 'si' === $fixed ? '1' : $fixed, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			if ( null === $fixed ) {
				return new WP_Error( 'ek00_invalid_fixed_quantity', __( 'Per la quantità fissa usa 1 (sì) oppure 0 (no).', 'bricosat-group' ) );
			}
			if ( $fixed ) {
				$entry['fixed_quantity'] = true;
			}
		}
		$capacity_input = $row['capacity'] ?? '';
		$capacity_input = is_string( $capacity_input ) ? trim( $capacity_input ) : $capacity_input;
		if ( $is_box || '' !== $capacity_input ) {
			$capacity = filter_var( $capacity_input, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			if ( false === $capacity ) {
				$message = $is_box
					? __( 'La quantità di prodotti per box deve essere un numero intero positivo.', 'bricosat-group' )
					: __( 'Il massimo di prodotti per confezione deve essere un numero intero positivo. Lascia il campo vuoto per non impostare un limite.', 'bricosat-group' );
				return new WP_Error( 'ek00_invalid_capacity', $message );
			}
			$entry['capacity'] = $capacity;
		}
		if ( '' !== $size ) {
			$entry['size'] = $size;
		}

		$image_input = $row['image_id'] ?? '';
		$can_select_image = current_user_can( 'upload_files' );
		$image_id = $existing[ $code ]['image_id'] ?? 0;
		if ( $can_select_image && isset( $row['image_id'] ) ) {
			$image_id = filter_var( $image_input, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		}
		if ( $image_id && 'attachment' === get_post_type( $image_id ) && wp_attachment_is_image( $image_id ) ) {
			$entry['image_id'] = (int) $image_id;
		} elseif ( $importing && '' !== trim( $image_input ) ) {
			return new WP_Error( 'ek00_invalid_image', __( 'Inserisci l’ID di un’immagine della Libreria media a cui hai accesso o lascia il campo vuoto.', 'bricosat-group' ) );
		}
		return $entry;
	}

	public static function save() {
		$catalog = self::submitted_catalog( self::SAVE_ACTION );
		$payload = $_POST['rows'] ?? null;
		$revision = $_POST['catalog_revision'] ?? '';
		$rows = is_string( $payload ) ? json_decode( wp_unslash( $payload ) ) : null;
		if ( ! is_array( $rows ) || ! is_string( $revision ) ) {
			self::redirect( $catalog, new WP_Error( 'ek00_invalid_catalog', __( 'Impossibile leggere le modifiche al catalogo. Ricarica la pagina e riprova.', 'bricosat-group' ) ) );
		}
		$result = self::change_catalog( self::catalog_option( $catalog ), static function ( $existing ) use ( $catalog, $rows, $revision ) {
			if ( ! hash_equals( self::revision( $existing ), $revision ) ) {
				return new WP_Error( 'ek00_catalog_changed', __( 'Il catalogo è cambiato dopo l’apertura della pagina. Controlla le voci aggiornate e applica di nuovo le modifiche.', 'bricosat-group' ) );
			}
			$updated = array();
			foreach ( $rows as $row ) {
				$entry = self::normalize_row( (array) $row, 'box' === $catalog, $existing );
				if ( is_wp_error( $entry ) ) {
					return $entry;
				}
				if ( isset( $updated[ $entry['code'] ] ) ) {
					return self::duplicate_error( $entry['code'] );
				}
				$updated[ $entry['code'] ] = $entry;
			}
			return $updated;
		} );
		self::redirect( $catalog, $result, __( 'Catalogo salvato.', 'bricosat-group' ) );
	}

	public static function import_csv() {
		$catalog = self::submitted_catalog( self::IMPORT_ACTION );
		$file = $_FILES['catalog_csv'] ?? array();
		$path = $file['tmp_name'] ?? '';
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $path ) || ! is_uploaded_file( $path ) ||
			! is_string( $file['name'] ?? null ) || 'csv' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) ) {
			self::redirect( 'import', new WP_Error( 'ek00_csv_upload', __( 'Carica un file con estensione .csv entro il limite di caricamento del sito.', 'bricosat-group' ) ) );
		}
		$stream = fopen( $path, 'rb' );
		if ( false === $stream ) {
			self::redirect( 'import', new WP_Error( 'ek00_csv_read', __( 'Impossibile leggere il file CSV.', 'bricosat-group' ) ) );
		}
		try {
			$records = Bricosat_Packaging_Csv::read( $stream, 'box' === $catalog );
		} finally {
			fclose( $stream );
		}
		if ( is_wp_error( $records ) ) {
			self::redirect( 'import', $records );
		}

		$entries = array();
		$numbers = array();
		foreach ( $records as $number => $row ) {
			$entry = self::normalize_row( $row, 'box' === $catalog, array(), true );
			if ( is_wp_error( $entry ) ) {
				self::redirect( 'import', Bricosat_Packaging_Csv::record_error( $number, $entry->get_error_message() ) );
			}
			$code = $entry['code'];
			if ( isset( $entries[ $code ] ) ) {
				self::redirect( 'import', Bricosat_Packaging_Csv::record_error( $number, self::duplicate_error( $code )->get_error_message() ) );
			}
			$entries[ $code ] = $entry;
			$numbers[ $code ] = $number;
		}
		$result = self::change_catalog( self::catalog_option( $catalog ), static function ( $existing ) use ( $entries, $numbers ) {
			foreach ( array_intersect_key( $numbers, $existing ) as $code => $number ) {
				return Bricosat_Packaging_Csv::record_error( $number, self::duplicate_error( $code )->get_error_message() );
			}
			return $existing + $entries;
		} );
		/* translators: %s: number of imported catalog entries. */
		$message = sprintf( _n( '%s voce importata.', '%s voci importate.', count( $entries ), 'bricosat-group' ), number_format_i18n( count( $entries ) ) );
		self::redirect( is_wp_error( $result ) ? 'import' : $catalog, $result, $message );
	}

	private static function redirect( $tab, $result, $message = '' ) {
		$token = wp_generate_password( 12, false );
		$error = is_wp_error( $result );
		set_transient( self::notice_key( $token ), array( 'error' => $error, 'message' => $error ? $result->get_error_message() : $message ), MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'ek00_notice', $token, self::url( $tab ) ), 303 );
		exit;
	}

	private static function notice_key( $token ) {
		return 'ek00_catalog_' . get_current_user_id() . '_' . $token;
	}

	public static function render() {
		$tab = $_GET['tab'] ?? 'confezioni';
		$tab = in_array( $tab, array( 'confezioni', 'box', 'import' ), true ) ? $tab : 'confezioni';
		$is_box = 'box' === $tab;
		$catalog = (array) get_option( self::catalog_option( $tab ), array() );
		$revision = self::revision( $catalog );
		$rows = array_values( $catalog );
		$price_label = $is_box ? __( 'Prezzo per box', 'bricosat-group' ) : __( 'Supplemento per confezione', 'bricosat-group' );
		$capacity_label = $is_box ? __( 'Max prodotti per box', 'bricosat-group' ) : __( 'Max prodotti per confezione', 'bricosat-group' );
		$notice = null;
		$token = $_GET['ek00_notice'] ?? '';
		if ( is_string( $token ) && preg_match( '/^[A-Za-z0-9]{12}$/D', $token ) ) {
			$key = self::notice_key( $token );
			$notice = get_transient( $key );
			delete_transient( $key );
		}
		require dirname( __DIR__ ) . '/templates/admin/packaging-settings.php';
	}

	private static function row( $index, $row, $is_box ) {
		$price_key = $is_box ? 'price' : 'surcharge';
		$price = isset( $row[ $price_key ] ) ? wc_format_localized_decimal( $row[ $price_key ] ) : '';
		$image_id = (int) ( $row['image_id'] ?? 0 );
		$preview = $image_id ? wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '' ) ) : '';
		require dirname( __DIR__ ) . '/templates/admin/packaging-row.php';
	}
}
