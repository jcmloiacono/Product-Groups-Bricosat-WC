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
	<?php if ( $is_box ) : ?>
		<p>
			<label for="ek00-box-capacity"><?php esc_html_e( 'Max prodotti per box', 'bricosat-group' ); ?></label>
			<input type="text" id="ek00-box-capacity" name="capacity" inputmode="numeric" pattern="[1-9][0-9]*" placeholder="25" required>
		</p>
	<?php endif; ?>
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
