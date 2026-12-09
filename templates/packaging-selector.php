<?php
/** Packaging options shared by grouped and standalone products. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<select name="<?php echo esc_attr( Evoklima_Packaging::FIELD ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php if ( $form_id ) : ?>form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'Confezione', 'evoklima-00-groups' ); ?>">
	<option value="" selected><?php esc_html_e( 'Senza confezione', 'evoklima-00-groups' ); ?></option>
	<?php foreach ( $options as $option ) : ?>
		<option value="<?php echo esc_attr( $option['code'] ); ?>" data-description="<?php echo esc_attr( $option['description'] ); ?>"><?php echo esc_html( Evoklima_Packaging::selector_label( $option ) ); ?></option>
	<?php endforeach; ?>
</select>
