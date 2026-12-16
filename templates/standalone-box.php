<?php
/** Packing controls in a standard WooCommerce product form. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ek00-standalone-packing" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-min-quantity="<?php echo esc_attr( $minimum ); ?>" data-max-quantity="<?php echo esc_attr( $maximum ); ?>">
	<div class="ek00-order-configuration">
		<div class="ek00-standalone-selectors">
			<?php if ( $options ) : ?>
				<?php $id = $box_id . '-confezione'; ?>
				<?php require __DIR__ . '/standalone-packaging.php'; ?>
			<?php endif; ?>
			<?php if ( $box_options ) : ?>
				<div class="ek00-standalone-field">
					<label for="<?php echo esc_attr( $box_id ); ?>"><?php esc_html_e( 'Box', 'bricosat-group' ); ?></label>
					<?php require __DIR__ . '/box-controls.php'; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="ek00-standalone-quantities">
			<?php if ( $options ) : ?>
				<?php require __DIR__ . '/pack-size.php'; ?>
			<?php endif; ?>
			<?php if ( $box_options ) : ?>
				<?php require __DIR__ . '/packs-per-box.php'; ?>
				<?php require __DIR__ . '/box-quantity.php'; ?>
			<?php endif; ?>
		</div>
		<small class="ek00-packing-status" aria-live="polite"></small>
	</div>
	<div class="ek00-standalone-total">
		<?php if ( $box_options ) : ?>
			<span class="ek00-boxed-total">
				<span id="<?php echo esc_attr( $box_id . '-total-pieces' ); ?>"><?php esc_html_e( 'Qtà pezzi', 'bricosat-group' ); ?></span>
				<output aria-labelledby="<?php echo esc_attr( $box_id . '-total-pieces' ); ?>" aria-atomic="true"></output>
			</span>
		<?php endif; ?>
		<div class="ek00-standalone-price">
			<span id="<?php echo esc_attr( $box_id . '-total-price' ); ?>"><?php esc_html_e( 'Prezzo totale', 'bricosat-group' ); ?></span>
			<output class="ek00-price" aria-labelledby="<?php echo esc_attr( $box_id . '-total-price' ); ?>" aria-live="polite" aria-atomic="true"><?php echo wp_kses_post( Evoklima_Packaging::total_html( $product, $minimum ) ); ?></output>
		</div>
	</div>
</div>
