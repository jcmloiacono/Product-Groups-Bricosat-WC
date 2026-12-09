<?php
/** Search result for a Danea product group. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;

wc_set_loop_prop( 'loop', wc_get_loop_prop( 'loop', 0 ) + 1 );

if ( function_exists( 'woodmart_loop_prop' ) ) {
	$loop = woodmart_loop_prop( 'woocommerce_loop' ) + 1;
	woodmart_set_loop_prop( 'woocommerce_loop', $loop );
	?>
	<div <?php wc_product_class( 'wd-product wd-col ek00-search-card', $product ); ?> data-loop="<?php echo esc_attr( $loop ); ?>" data-id="<?php echo esc_attr( $product->get_id() ); ?>">
		<?php Evoklima_00_Product_Groups::render_search_group( $product ); ?>
	</div>
	<?php
} else {
	?>
	<li <?php wc_product_class( 'ek00-search-card', $product ); ?>>
		<?php Evoklima_00_Product_Groups::render_search_group( $product ); ?>
	</li>
	<?php
}
