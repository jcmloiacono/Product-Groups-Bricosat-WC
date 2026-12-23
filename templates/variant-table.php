<?php
/** Product group variants and cart summary. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="ek00-cart-summary" data-cart-group="<?php echo esc_attr( $group_id ); ?>" <?php if ( is_singular( 'product' ) ) : ?>data-show-empty<?php endif; ?> aria-label="<?php esc_attr_e( 'Già nel carrello', 'bricosat-group' ); ?>" hidden>
	<div class="ek00-cart-summary-heading">
		<strong><?php esc_html_e( 'Già nel carrello', 'bricosat-group' ); ?></strong>
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Vai al carrello', 'bricosat-group' ); ?></a>
	</div>
	<p class="ek00-cart-summary-message" aria-live="polite" hidden></p>
	<ul class="ek00-cart-summary-lines"></ul>
	<template>
		<li>
			<div class="ek00-cart-summary-item">
				<strong></strong><span class="ek00-cart-item-name"></span><span class="ek00-cart-item-packaging"></span><span class="ek00-cart-item-packing" hidden></span>
			</div>
			<form class="ek00-cart-summary-controls" novalidate>
				<fieldset>
					<label class="ek00-cart-packaging" hidden><?php esc_html_e( 'Confezione', 'bricosat-group' ); ?> <select name="packaging" disabled></select></label>
					<label><?php esc_html_e( 'Qtà', 'bricosat-group' ); ?> <input type="number" name="quantity" required></label>
					<button type="submit" class="ek00-cart-update"><?php esc_html_e( 'Aggiorna', 'bricosat-group' ); ?></button>
					<button type="button" class="ek00-cart-remove"><?php esc_html_e( 'Rimuovi', 'bricosat-group' ); ?></button>
				</fieldset>
			</form>
			<div class="ek00-cart-line-subtotal">
				<span><?php esc_html_e( 'Subtotale', 'bricosat-group' ); ?></span>
				<strong class="ek00-cart-amount"></strong>
			</div>
		</li>
	</template>
	<p class="ek00-cart-group-total" aria-live="polite" aria-atomic="true" hidden>
		<strong><?php esc_html_e( 'Totale gruppo', 'bricosat-group' ); ?></strong>
		<strong class="ek00-cart-amount"></strong>
	</p>
	<p class="ek00-cart-summary-feedback" role="status" hidden></p>
</section>
<div class="ek00-scroll" tabindex="0" role="region" aria-label="Varianti">
	<table role="table" class="ek00-variants-table">
		<colgroup>
			<col class="ek00-col-sku">
			<col class="ek00-col-reference">
			<col class="ek00-col-packaging">
			<col class="ek00-col-pack-size">
			<col class="ek00-col-box">
			<col class="ek00-col-packs-per-box">
			<col class="ek00-col-box-quantity">
			<col>
		</colgroup>
		<thead role="rowgroup"><tr role="row">
			<th scope="col" role="columnheader"><?php esc_html_e( 'Cod', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader" class="ek00-description"><?php esc_html_e( 'Ref', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader" title="<?php esc_attr_e( 'Confezione', 'bricosat-group' ); ?>"><?php esc_html_e( 'Conf.', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader" title="<?php esc_attr_e( 'Pezzi per confezione', 'bricosat-group' ); ?>"><?php esc_html_e( 'P.P Conf.', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader"><?php esc_html_e( 'Box', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader" title="<?php esc_attr_e( 'Confezioni per box', 'bricosat-group' ); ?>"><?php esc_html_e( 'Conf. per box', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader"><?php esc_html_e( 'Qta. Box', 'bricosat-group' ); ?></th>
			<th scope="col" role="columnheader"><?php esc_html_e( 'Prezzo Totale', 'bricosat-group' ); ?></th>
		</tr></thead>
		<tbody role="rowgroup">
			<?php foreach ( $variants as $variant ) : ?>
				<?php self::render_variant_row( $variant['product'], $variant['reference'] ); ?>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
