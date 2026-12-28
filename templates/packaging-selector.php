<?php
/** Packaging options shared by grouped and standalone products. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<select name="<?php echo esc_attr( Evoklima_Packaging::FIELD ); ?>" id="<?php echo esc_attr( $id ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> aria-describedby="<?php echo esc_attr( $id . '-description' ); ?>" aria-label="<?php esc_attr_e( 'Confezione', 'bricosat-group' ); ?>">
	<option value="" selected><?php esc_html_e( 'Senza confezione', 'bricosat-group' ); ?></option>
	<?php foreach ( $options as $option ) : ?>
		<?php
		$image_id = (int) ( $option['image_id'] ?? 0 );
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : false;
		$size = $option['size'] ?? '';
		$label = $option['code'] . ( '' === $size ? '' : ' · ' . $size );
		$price = html_entity_decode( wp_strip_all_tags( wc_price( $option['surcharge'], array( 'in_span' => false ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		/* translators: 1: packaging description, 2: price per pack. */
		$caption = sprintf( __( '%1$s · %2$s/conf.', 'bricosat-group' ), $option['description'], $price );
		$capacity = (int) ( $option['capacity'] ?? 0 );
		$fixed = ! empty( $option['fixed_quantity'] );
		if ( $capacity > 0 ) {
			/* translators: %d: fixed or maximum number of pieces per pack. */
			$caption .= ' · ' . sprintf( $fixed ? __( 'Qtà fissa %d pz/conf.', 'bricosat-group' ) : __( 'Max %d pz/conf.', 'bricosat-group' ), $capacity );
		}
		?>
		<option value="<?php echo esc_attr( $option['code'] ); ?>" data-description="<?php echo esc_attr( $caption ); ?>"<?php if ( $capacity > 0 ) : ?> data-capacity="<?php echo esc_attr( $capacity ); ?>" data-fixed-quantity="<?php echo $fixed ? '1' : '0'; ?>" data-capacity-error="<?php echo esc_attr( Bricosat_Boxes::pack_capacity_message( $option ) ); ?>"<?php endif; ?><?php if ( '' !== $size ) : ?> data-size="<?php echo esc_attr( $size ); ?>"<?php endif; ?><?php if ( $image_url ) : ?> data-image="<?php echo esc_url( $image_url ); ?>"<?php endif; ?>><?php echo esc_html( $label ); ?></option>
	<?php endforeach; ?>
</select>
