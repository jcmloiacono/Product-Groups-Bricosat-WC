<?php
/** Packaging field on standalone product forms. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ek00-standalone-field">
	<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Confezione', 'bricosat-group' ); ?></label>
	<div class="ek00-confezione-layout">
		<?php self::render_selector( $options, $id ); ?>
		<small class="ek00-confezione-description" id="<?php echo esc_attr( $id . '-description' ); ?>"></small>
	</div>
</div>
