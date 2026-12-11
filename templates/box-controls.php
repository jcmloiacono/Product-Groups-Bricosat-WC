<?php
/** Packing controls associated with the variant purchase form. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( $options ) : ?>
	<label class="ek00-pack-size" hidden>
		<?php esc_html_e( 'Pezzi per confezione', 'bricosat-group' ); ?>
		<input type="number" name="<?php echo esc_attr( Bricosat_Boxes::PACK_SIZE ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> value="1" min="1" step="1" inputmode="numeric" required disabled>
	</label>
<?php endif; ?>
<?php if ( $box_options ) : ?>
	<?php $box_id = $form_id ? $form_id . '-box' : $box_id; ?>
	<div class="ek00-confezione-layout ek00-box-picker">
		<select name="<?php echo esc_attr( Bricosat_Boxes::FIELD ); ?>" id="<?php echo esc_attr( $box_id ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> aria-label="<?php esc_attr_e( 'Box', 'bricosat-group' ); ?>" aria-describedby="<?php echo esc_attr( $box_id . '-description' ); ?>">
			<option value=""><?php esc_html_e( 'Senza box', 'bricosat-group' ); ?></option>
			<?php foreach ( $box_options as $box ) : ?>
				<?php
				$size = $box['size'] ?? '';
				$image = empty( $box['image_id'] ) ? false : wp_get_attachment_image_url( $box['image_id'], 'medium' );
				$price = html_entity_decode( wp_strip_all_tags( wc_price( $box['price'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				/* translators: 1: the box description, 2: maximum number of pieces, 3: the price per box. */
				$caption = sprintf( __( '%1$s · Max %2$d pz · %3$s/box', 'bricosat-group' ), $box['description'], $box['capacity'], $price );
				?>
				<option value="<?php echo esc_attr( $box['code'] ); ?>" data-capacity="<?php echo esc_attr( $box['capacity'] ); ?>" data-description="<?php echo esc_attr( $caption ); ?>"<?php if ( '' !== $size ) : ?> data-size="<?php echo esc_attr( $size ); ?>"<?php endif; ?><?php if ( $image ) : ?> data-image="<?php echo esc_url( $image ); ?>"<?php endif; ?>><?php echo esc_html( $box['code'] . ( '' === $size ? '' : ' · ' . $size ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<small class="ek00-confezione-description" id="<?php echo esc_attr( $box_id . '-description' ); ?>"></small>
	</div>
	<div class="ek00-box-counts" hidden>
		<label>
			<span data-pack-label="<?php esc_attr_e( 'Confezioni per box', 'bricosat-group' ); ?>" data-piece-label="<?php esc_attr_e( 'Pezzi per box', 'bricosat-group' ); ?>"><?php esc_html_e( 'Confezioni per box', 'bricosat-group' ); ?></span>
			<input type="number" name="<?php echo esc_attr( Bricosat_Boxes::PACKS_PER_BOX ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> value="1" min="1" step="1" inputmode="numeric" required disabled>
		</label>
		<label>
			<?php esc_html_e( 'Numero di box', 'bricosat-group' ); ?>
			<input type="number" name="<?php echo esc_attr( Bricosat_Boxes::BOX_COUNT ); ?>"<?php if ( $form_id ) : ?> form="<?php echo esc_attr( $form_id ); ?>"<?php endif; ?> value="1" min="1" step="1" inputmode="numeric" required disabled>
		</label>
	</div>
<?php endif; ?>
<small class="ek00-packing-status" aria-live="polite"></small>
