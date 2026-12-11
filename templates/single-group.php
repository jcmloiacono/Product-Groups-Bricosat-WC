<?php
/** Variant table on the product page. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ek00-group ek00-single">
	<h3><?php echo esc_html( sprintf( 'Varianti di “%s”', $title ) ); ?></h3>
	<?php self::render_variant_table( $rows, $product->get_id(), $title ); ?>
</div>
