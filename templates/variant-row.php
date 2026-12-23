<?php
/** One purchasable product in a group. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<tr role="row" class="ek00-variant-row" data-min-quantity="<?php echo esc_attr( $minimum ); ?>" data-max-quantity="<?php echo esc_attr( $maximum ); ?>">
	<th scope="row" role="rowheader" class="ek00-sku" data-label="<?php esc_attr_e( 'Cod', 'bricosat-group' ); ?>"><?php echo esc_html( $product->get_sku() ); ?></th>
	<td role="cell" class="ek00-description" data-label="<?php esc_attr_e( 'Ref', 'bricosat-group' ); ?>"><?php echo esc_html( $reference ); ?></td>
	<td role="cell" class="ek00-confezione" data-label="<?php esc_attr_e( 'Confezione', 'bricosat-group' ); ?>">
		<?php if ( $options ) : ?>
			<?php $selector_id = $form_id . '-confezione'; ?>
			<div class="ek00-confezione-layout">
				<?php self::render_selector( $options, $selector_id, $form_id ); ?>
				<small class="ek00-confezione-description" id="<?php echo esc_attr( $selector_id . '-description' ); ?>"></small>
			</div>
		<?php else : ?>
			<span class="ek00-packing-placeholder" aria-label="Nessuna confezione">–</span>
		<?php endif; ?>
	</td>
	<td role="cell" class="ek00-packing-field">
		<?php if ( $options ) { require __DIR__ . '/pack-size.php'; } ?>
		<span class="ek00-packing-placeholder">–</span>
	</td>
	<td role="cell" class="ek00-variant-box" data-label="<?php esc_attr_e( 'Box', 'bricosat-group' ); ?>">
		<?php if ( $box_options ) : ?>
			<?php require __DIR__ . '/box-controls.php'; ?>
		<?php else : ?>
			<span class="ek00-packing-placeholder" aria-label="<?php esc_attr_e( 'Nessun box', 'bricosat-group' ); ?>">–</span>
		<?php endif; ?>
	</td>
	<td role="cell" class="ek00-packing-field">
		<?php if ( $box_options ) { require __DIR__ . '/packs-per-box.php'; } ?>
		<span class="ek00-packing-placeholder">–</span>
	</td>
	<td role="cell" class="ek00-packing-field">
		<?php if ( $box_options ) { require __DIR__ . '/box-quantity.php'; } ?>
		<span class="ek00-packing-placeholder">–</span>
	</td>
	<td role="cell" class="ek00-variant-total">
		<?php if ( $can_add && ! $product->is_sold_individually() ) : ?>
			<div class="ek00-total-quantity">
				<label for="<?php echo esc_attr( $form_id . '-quantity' ); ?>"><?php esc_html_e( 'Qtà pezzi', 'bricosat-group' ); ?></label>
				<span class="ek00-stepper">
					<button type="button" data-ek00-step="-1" aria-label="<?php esc_attr_e( 'Diminuisci', 'bricosat-group' ); ?>">−</button>
					<input type="number" id="<?php echo esc_attr( $form_id . '-quantity' ); ?>" name="quantity" form="<?php echo esc_attr( $form_id ); ?>" value="<?php echo esc_attr( $minimum ); ?>" min="<?php echo esc_attr( $minimum ); ?>" <?php if ( $maximum > 0 ) : ?>max="<?php echo esc_attr( $maximum ); ?>"<?php endif; ?> step="1" required>
					<button type="button" data-ek00-step="1" aria-label="<?php esc_attr_e( 'Aumenta', 'bricosat-group' ); ?>">+</button>
				</span>
			</div>
		<?php endif; ?>
		<?php if ( $box_options ) : ?>
			<div class="ek00-boxed-total">
				<span id="<?php echo esc_attr( $form_id . '-boxed-total' ); ?>"><?php esc_html_e( 'Qtà pezzi', 'bricosat-group' ); ?></span>
				<output aria-labelledby="<?php echo esc_attr( $form_id . '-boxed-total' ); ?>" aria-atomic="true"></output>
			</div>
		<?php endif; ?>
		<div class="ek00-purchase-total">
			<output class="ek00-price" aria-live="polite" aria-atomic="true"><?php echo wp_kses_post( $total ); ?></output>
			<?php if ( $can_add ) : ?>
				<form method="post" id="<?php echo esc_attr( $form_id ); ?>" class="ek00-purchase-form">
					<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>">
					<input type="hidden" name="ek00_group_form" value="1">
					<?php wp_referer_field(); ?>
					<?php if ( $product->is_sold_individually() ) : ?>
						<input type="hidden" name="quantity" value="<?php echo esc_attr( $minimum ); ?>">
					<?php endif; ?>
					<button type="submit" class="ek00-add"><?php esc_html_e( 'Aggiungi', 'bricosat-group' ); ?></button>
					<span class="screen-reader-text ek00-add-status" role="status" data-pending-text="<?php esc_attr_e( 'Aggiunta al carrello in corso…', 'bricosat-group' ); ?>"></span>
				</form>
			<?php elseif ( $purchasable ) : ?>
				<a class="ek00-add" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"><?php echo esc_html( $product->add_to_cart_text() ); ?></a>
			<?php else : ?>
				<span class="ek00-unavailable"><?php esc_html_e( 'Non disponibile', 'bricosat-group' ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( $options || $box_options ) : ?>
			<small class="ek00-packing-status" aria-live="polite"></small>
		<?php endif; ?>
		<?php if ( $on_backorder ) : ?>
			<small class="ek00-backorder"><?php esc_html_e( 'Su ordinazione', 'bricosat-group' ); ?></small>
		<?php endif; ?>
	</td>
</tr>
