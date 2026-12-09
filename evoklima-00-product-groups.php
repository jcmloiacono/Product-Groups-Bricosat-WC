<?php
/**
 * Plugin Name: Evoklima – Gruppi prodotto 00_
 * Description: Raggruppa le varianti Danea per prodotto padre in ricerca, catalogo e scheda prodotto WooCommerce.
 * Version: 1.3.5
 * Author: Evoklima
 * Requires Plugins: woocommerce
 * Text Domain: evoklima-00-groups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BRICOSAT_PRODUCT_GROUPS_FILE', __FILE__ );
define( 'BRICOSAT_PRODUCT_GROUPS_VERSION', '1.3.5' );

require_once __DIR__ . '/includes/class-product-groups.php';
require_once __DIR__ . '/includes/class-packaging.php';
require_once __DIR__ . '/includes/class-group-cart.php';
require_once __DIR__ . '/includes/class-storefront.php';

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	Evoklima_00_Product_Groups::init();
	Evoklima_Packaging::init();
	Evoklima_Group_Cart::init();
	Evoklima_Storefront::init();

	if ( is_admin() ) {
		require_once __DIR__ . '/includes/class-packaging-admin.php';
		Evoklima_Packaging_Admin::init();
	}
} );
