<?php
/**
 * Plugin Name: Bricosat – Gruppi prodotto e Confezioni
 * Plugin URI: https://mloiacono.it
 * Description: Raggruppa le varianti Danea per prodotto padre in ricerca, catalogo e scheda prodotto WooCommerce.
 * Version: 1.4.15
 * Author: Mloiacono.it
 * Author URI: https://mloiacono.it
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: bricosat-group
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BRICOSAT_PRODUCT_GROUPS_FILE', __FILE__ );
define( 'BRICOSAT_PRODUCT_GROUPS_VERSION', '1.4.15' );

require_once __DIR__ . '/includes/class-product-groups.php';
require_once __DIR__ . '/includes/class-variant-titles.php';
require_once __DIR__ . '/includes/class-packaging.php';
require_once __DIR__ . '/includes/class-boxes.php';
require_once __DIR__ . '/includes/class-danea-export.php';
require_once __DIR__ . '/includes/class-group-cart.php';
require_once __DIR__ . '/includes/class-storefront.php';

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	Evoklima_00_Product_Groups::init();
	Evoklima_Variant_Titles::init();
	Evoklima_Packaging::init();
	Bricosat_Boxes::init();
	Bricosat_Danea_Export::init();
	Evoklima_Group_Cart::init();
	Evoklima_Storefront::init();

	if ( is_admin() ) {
		require_once __DIR__ . '/includes/class-packaging-admin.php';
		Evoklima_Packaging_Admin::init();
	}
} );
