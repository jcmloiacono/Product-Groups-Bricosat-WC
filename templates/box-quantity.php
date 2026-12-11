<?php
/** Number of identical boxes, associated with the purchase form. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<label class="ek00-box-quantity" hidden>
	<span<?php if ( $form_id ) : ?> class="screen-reader-text"<?php endif; ?>><?php esc_html_e( 'Numero di box', 'bricosat-group' ); ?></span>
	<input type="number" class="ek00-packing-input" name="<?php echo esc_attr( Bricosat_Boxes::BOX_COUNT ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> value="1" min="1" step="1" inputmode="numeric" required disabled>
</label>
