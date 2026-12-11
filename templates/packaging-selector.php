<?php
/** Packaging options shared by grouped and standalone products. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<select name="<?php echo esc_attr( Evoklima_Packaging::FIELD ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php if ( $form_id ) : ?>form="<?php echo esc_attr( $form_id ); ?>" aria-describedby="<?php echo esc_attr( $id . '-description' ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'Confezione', 'bricosat-group' ); ?>">
	<option value="" selected><?php esc_html_e( 'Senza confezione', 'bricosat-group' ); ?></option>
	<?php foreach ( $options as $option ) : ?>
		<?php
		$image_id = (int) ( $option['image_id'] ?? 0 );
		$image_url = $form_id && $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : false;
		$label = $form_id ? $option['code'] : Evoklima_Packaging::selector_label( $option );
		?>
		<option value="<?php echo esc_attr( $option['code'] ); ?>" data-description="<?php echo esc_attr( $option['description'] ); ?>"<?php if ( $image_url ) : ?> data-image="<?php echo esc_url( $image_url ); ?>" data-image-alt="<?php echo esc_attr( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ); ?>"<?php endif; ?>><?php echo esc_html( $label ); ?></option>
	<?php endforeach; ?>
</select>
