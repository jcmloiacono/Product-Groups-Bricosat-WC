<?php
/** Box selector associated with the purchase form. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( $box_options ) : ?>
	<?php $box_id = $form_id ? $form_id . '-box' : $box_id; ?>
	<div class="ek00-confezione-layout ek00-box-picker">
		<select name="<?php echo esc_attr( Bricosat_Boxes::FIELD ); ?>" id="<?php echo esc_attr( $box_id ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'Box', 'bricosat-group' ); ?>" aria-describedby="<?php echo esc_attr( $box_id . '-description' ); ?>">
			<?php if ( ! Bricosat_Boxes::requires_box( $box_options ) ) : ?>
				<option value=""><?php esc_html_e( 'Senza box', 'bricosat-group' ); ?></option>
			<?php endif; ?>
			<?php foreach ( $box_options as $box ) : ?>
				<?php
				$size = $box['size'] ?? '';
				$image = empty( $box['image_id'] ) ? false : wp_get_attachment_image_url( $box['image_id'], 'medium' );
				$price = html_entity_decode( wp_strip_all_tags( wc_price( $box['price'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				/* translators: 1: the box description, 2: maximum number of pieces, 3: the price per box. */
				$caption = sprintf(
					! empty( $box['fixed_quantity'] ) ? __( '%1$s · Qtà fissa %2$d pz · %3$s/box', 'bricosat-group' ) : __( '%1$s · Max %2$d pz · %3$s/box', 'bricosat-group' ),
					$box['description'], $box['capacity'], $price
				);
				?>
				<option value="<?php echo esc_attr( $box['code'] ); ?>" data-capacity="<?php echo esc_attr( $box['capacity'] ); ?>"<?php if ( ! empty( $box['fixed_quantity'] ) ) : ?> data-fixed-quantity="1"<?php endif; ?> data-description="<?php echo esc_attr( $caption ); ?>"<?php if ( '' !== $size ) : ?> data-size="<?php echo esc_attr( $size ); ?>"<?php endif; ?><?php if ( $image ) : ?> data-image="<?php echo esc_url( $image ); ?>"<?php endif; ?>><?php echo esc_html( $box['code'] . ( '' === $size ? '' : ' · ' . $size ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<small class="ek00-confezione-description" id="<?php echo esc_attr( $box_id . '-description' ); ?>"></small>
	</div>
<?php endif; ?>
