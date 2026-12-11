<?php
/** Title, image and variants for a matching product group. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ek00-search-heading">
	<a class="ek00-search-image" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $title ); ?>"><?php echo $image_product->get_image( 'woocommerce_thumbnail' ); ?></a>
	<div>
		<h2 class="ek00-parent-name"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h2>
		<?php if ( Evoklima_00_Product_Groups::is_parent( $product ) ) : ?>
			<span class="ek00-family-code"><?php echo esc_html( $product->get_sku() ); ?></span>
		<?php endif; ?>
	</div>
</div>
<?php self::render_variant_table( $rows, $product->get_id(), $title ); ?>
