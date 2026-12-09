<?php
/** Packaging field on standalone product forms. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="ek00-standalone-confezione">
	<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Confezione', 'evoklima-00-groups' ); ?></label>
	<?php self::render_selector( $options, $id ); ?>
</p>
