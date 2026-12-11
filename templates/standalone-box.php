<?php
/** Packing controls in a standard WooCommerce product form. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ek00-standalone-packing" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-min-quantity="<?php echo esc_attr( $minimum ); ?>" data-max-quantity="<?php echo esc_attr( $maximum ); ?>">
	<div class="ek00-order-configuration">
		<?php if ( $options ) : ?>
			<?php $id = $box_id . '-confezione'; ?>
			<?php require __DIR__ . '/standalone-packaging.php'; ?>
			<?php require __DIR__ . '/pack-size.php'; ?>
		<?php endif; ?>
		<?php require __DIR__ . '/box-controls.php'; ?>
		<?php require __DIR__ . '/packs-per-box.php'; ?>
		<?php require __DIR__ . '/box-quantity.php'; ?>
		<small class="ek00-packing-status" aria-live="polite"></small>
	</div>
	<p><?php esc_html_e( 'Prezzo totale', 'bricosat-group' ); ?> <output class="ek00-price" aria-live="polite" aria-atomic="true"><?php echo wp_kses_post( Evoklima_Packaging::total_html( $product, $minimum ) ); ?></output></p>
</div>
