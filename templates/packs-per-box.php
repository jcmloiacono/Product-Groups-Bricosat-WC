<?php
/** Count of bags or loose pieces in one box. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<label class="ek00-packs-per-box" hidden>
	<span data-pack-label="<?php esc_attr_e( 'Confezioni per box', 'bricosat-group' ); ?>" data-piece-label="<?php esc_attr_e( 'Pezzi per box', 'bricosat-group' ); ?>"><?php esc_html_e( 'Confezioni per box', 'bricosat-group' ); ?></span>
	<input type="number" class="ek00-packing-input" name="<?php echo esc_attr( Bricosat_Boxes::PACKS_PER_BOX ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> value="1" min="1" step="1" inputmode="numeric" required disabled>
</label>
