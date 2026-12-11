<?php
/** One purchasable product in a group. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<tr class="ek00-variant-row" data-min-quantity="<?php echo esc_attr( $minimum ); ?>" data-max-quantity="<?php echo esc_attr( $maximum ); ?>">
	<th scope="row" class="ek00-sku"><?php echo esc_html( $product->get_sku() ); ?></th>
	<td class="ek00-description"><?php echo esc_html( $reference ); ?></td>
	<td>
		<?php if ( $can_add && ! $product->is_sold_individually() ) : ?>
			<span class="ek00-stepper">
				<button type="button" data-ek00-step="-1" aria-label="Diminuisci">−</button>
				<input type="number" name="quantity" form="<?php echo esc_attr( $form_id ); ?>" value="<?php echo esc_attr( $minimum ); ?>" min="<?php echo esc_attr( $minimum ); ?>" <?php if ( $maximum > 0 ) : ?>max="<?php echo esc_attr( $maximum ); ?>"<?php endif; ?> step="1" aria-label="Quantità" required>
				<button type="button" data-ek00-step="1" aria-label="Aumenta">+</button>
			</span>
		<?php else : ?>
			<?php echo esc_html( $can_add ? $minimum : '–' ); ?>
		<?php endif; ?>
	</td>
	<td class="ek00-confezione">
		<?php if ( $options || $box_options ) : ?>
			<div class="ek00-order-configuration">
				<?php if ( $options ) : ?>
					<?php $selector_id = $form_id . '-confezione'; ?>
					<div class="ek00-confezione-layout">
						<?php self::render_selector( $options, $selector_id, $form_id ); ?>
						<small class="ek00-confezione-description" id="<?php echo esc_attr( $selector_id . '-description' ); ?>"></small>
					</div>
				<?php endif; ?>
				<?php require __DIR__ . '/box-controls.php'; ?>
			</div>
		<?php else : ?>
			<span aria-label="Nessuna confezione">–</span>
		<?php endif; ?>
	</td>
	<td><output class="ek00-price" aria-live="polite" aria-atomic="true"><?php echo wp_kses_post( $total ); ?></output></td>
	<td>
		<?php if ( $can_add ) : ?>
			<form method="post" id="<?php echo esc_attr( $form_id ); ?>" class="ek00-purchase-form">
				<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>">
				<input type="hidden" name="ek00_group_form" value="1">
				<?php wp_referer_field(); ?>
				<?php if ( $product->is_sold_individually() ) : ?>
					<input type="hidden" name="quantity" value="<?php echo esc_attr( $minimum ); ?>">
				<?php endif; ?>
				<button type="submit" class="ek00-add">Aggiungi</button>
			</form>
			<?php if ( $on_backorder ) : ?>
				<small class="ek00-backorder">Su ordinazione</small>
			<?php endif; ?>
		<?php elseif ( $purchasable ) : ?>
			<a class="ek00-add" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"><?php echo esc_html( $product->add_to_cart_text() ); ?></a>
		<?php else : ?>
			<span class="ek00-unavailable">Non disponibile</span>
		<?php endif; ?>
	</td>
</tr>
