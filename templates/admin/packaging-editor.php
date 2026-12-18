<?php
/** Form for adding or editing a catalog entry. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form id="ek00-packaging-editor" class="card ek00-packaging-editor" aria-labelledby="ek00-packaging-editor-heading" hidden>
	<h2 id="ek00-packaging-editor-heading" data-add-title="<?php echo esc_attr( $is_box ? __( 'Aggiungi box', 'bricosat-group' ) : __( 'Aggiungi confezione', 'bricosat-group' ) ); ?>" data-edit-title="<?php echo esc_attr( $is_box ? __( 'Modifica box', 'bricosat-group' ) : __( 'Modifica confezione', 'bricosat-group' ) ); ?>"></h2>
	<p>
		<label for="ek00-packaging-code"><?php esc_html_e( 'Codice', 'bricosat-group' ); ?></label>
		<input type="text" id="ek00-packaging-code" name="code" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{0,31}" title="<?php esc_attr_e( 'Usa lettere, numeri, trattini o trattini bassi.', 'bricosat-group' ); ?>" data-duplicate-message="<?php esc_attr_e( 'Questo codice è già presente.', 'bricosat-group' ); ?>" required>
	</p>
	<p>
		<label for="ek00-packaging-size"><?php esc_html_e( 'Misura', 'bricosat-group' ); ?></label>
		<input type="text" id="ek00-packaging-size" name="size" placeholder="8x8">
	</p>
	<p>
		<label for="ek00-packaging-description"><?php esc_html_e( 'Descrizione', 'bricosat-group' ); ?></label>
		<input type="text" id="ek00-packaging-description" name="description" pattern=".*\S.*" required>
	</p>
	<p>
		<?php if ( $is_box ) : ?>
			<label class="ek00-fixed-quantity-toggle">
				<input type="checkbox" name="fixed_quantity" value="1">
				<?php esc_html_e( 'Qta Fissa', 'bricosat-group' ); ?>
			</label>
		<?php endif; ?>
		<label for="ek00-packaging-capacity"<?php if ( $is_box ) : ?> data-max-label="<?php echo esc_attr( $capacity_label ); ?>" data-fixed-label="<?php esc_attr_e( 'Qtà fissa per box', 'bricosat-group' ); ?>"<?php endif; ?>><?php echo esc_html( $capacity_label ); ?></label>
		<input type="text" id="ek00-packaging-capacity" name="capacity" inputmode="numeric" pattern="[1-9][0-9]*"<?php if ( $is_box ) : ?> required<?php else : ?> aria-describedby="ek00-packaging-capacity-help"<?php endif; ?>>
		<?php if ( ! $is_box ) : ?>
			<span id="ek00-packaging-capacity-help" class="description"><?php esc_html_e( 'Lascia vuoto per non impostare un limite per confezione.', 'bricosat-group' ); ?></span>
		<?php endif; ?>
	</p>
	<p>
		<label for="ek00-packaging-price">
			<?php echo esc_html( $price_label ); ?> (<?php echo esc_html( get_woocommerce_currency() ); ?>)
		</label>
		<input type="text" id="ek00-packaging-price" name="<?php echo esc_attr( $is_box ? 'price' : 'surcharge' ); ?>" inputmode="decimal" pattern="[0-9]+([.,][0-9]+)?" placeholder="0,50" required>
	</p>
	<div class="ek00-packaging-image-preview"></div>
	<?php if ( current_user_can( 'upload_files' ) ) : ?>
		<p>
			<input type="hidden" name="image_id">
			<button type="button" class="button" data-select-packaging-image data-use-image-label="<?php esc_attr_e( 'Usa questa immagine', 'bricosat-group' ); ?>"><?php esc_html_e( 'Scegli immagine', 'bricosat-group' ); ?></button>
			<button type="button" class="button-link button-link-delete" data-clear-packaging-image hidden><?php esc_html_e( 'Rimuovi immagine', 'bricosat-group' ); ?></button>
		</p>
	<?php endif; ?>
	<p class="submit">
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Applica', 'bricosat-group' ); ?></button>
		<button type="button" class="button" data-cancel-packaging><?php esc_html_e( 'Annulla', 'bricosat-group' ); ?></button>
	</p>
</form>
