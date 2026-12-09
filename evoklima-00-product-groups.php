<?php
/** Migrate installations that still use the original plugin entry point. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/bricosat-product-groups.php';

add_action( 'plugins_loaded', static function () {
	$legacy = plugin_basename( __FILE__ );
	$current = plugin_basename( BRICOSAT_PRODUCT_GROUPS_FILE );

	$active_plugins = (array) get_option( 'active_plugins', array() );
	if ( in_array( $legacy, $active_plugins, true ) ) {
		$active_plugins = array_map( static fn ( $plugin ) => $legacy === $plugin ? $current : $plugin, $active_plugins );
		update_option( 'active_plugins', array_values( array_unique( $active_plugins ) ) );
	}

	if ( is_multisite() ) {
		$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
		if ( isset( $network_plugins[ $legacy ] ) ) {
			$network_plugins[ $current ] ??= $network_plugins[ $legacy ];
			unset( $network_plugins[ $legacy ] );
			update_site_option( 'active_sitewide_plugins', $network_plugins );
		}
	}
}, 5 );
