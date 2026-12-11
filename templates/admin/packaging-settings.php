<?php
/** WooCommerce packaging settings. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 id="ek00-packaging-heading">Confezioni Danea</h1>
	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Cataloghi Danea', 'bricosat-group' ); ?>">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>" class="nav-tab<?php echo $is_box ? '' : ' nav-tab-active'; ?>"<?php echo $is_box ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Confezioni', 'bricosat-group' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=box' ) ); ?>" class="nav-tab<?php echo $is_box ? ' nav-tab-active' : ''; ?>"<?php echo $is_box ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Box', 'bricosat-group' ); ?></a>
	</nav>
	<?php if ( $is_box ) : ?>
		<p>Usa gli stessi codici di <strong>Libero 2</strong> in Danea. Per un articolo con più box, separa i codici con un punto e virgola, ad esempio <code>BOX25;BOX100</code>.</p>
	<?php else : ?>
		<p>Usa gli stessi codici di <strong>Libero 1</strong> in Danea. Per un articolo con più confezioni, separa i codici con un punto e virgola, ad esempio <code>BC1;BC2;B1</code>.</p>
		<p>Il supplemento viene aggiunto a ogni confezione, con la stessa impostazione fiscale del prezzo del prodotto.</p>
	<?php endif; ?>
	<?php settings_errors(); ?>
	<form id="ek00-packaging-catalog" method="post" action="options.php">
		<?php settings_fields( $option ); ?>
		<input type="hidden" name="<?php echo esc_attr( $option ); ?>[_empty]" value="">
		<div class="ek00-packaging-table-scroll" role="region" aria-labelledby="ek00-packaging-heading" tabindex="0">
			<table class="widefat striped" id="ek00-packaging-settings">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Immagine', 'bricosat-group' ); ?></th>
						<th scope="col">Codice</th>
						<th scope="col"><?php esc_html_e( 'Misura', 'bricosat-group' ); ?></th>
						<th scope="col">Descrizione</th>
						<?php if ( $is_box ) : ?>
							<th scope="col"><?php esc_html_e( 'Max prodotti per box', 'bricosat-group' ); ?></th>
						<?php endif; ?>
						<th scope="col"><?php echo esc_html( $price_label ); ?> (<?php echo esc_html( get_woocommerce_currency() ); ?>)</th>
						<th scope="col" class="ek00-packaging-actions"><?php esc_html_e( 'Azioni', 'bricosat-group' ); ?></th>
					</tr>
				</thead>
				<tbody data-next="<?php echo esc_attr( count( $rows ) ); ?>">
					<?php foreach ( $rows as $index => $row ) { self::row( $index, $row, $option ); } ?>
				</tbody>
			</table>
		</div>
		<template id="ek00-packaging-row"><?php self::row( '__index__', array(), $option ); ?></template>
		<p><button type="button" class="button" id="ek00-add-packaging"><?php echo esc_html( $is_box ? __( 'Aggiungi box', 'bricosat-group' ) : __( 'Aggiungi confezione', 'bricosat-group' ) ); ?></button></p>
		<?php submit_button(); ?>
	</form>
	<?php require __DIR__ . '/packaging-editor.php'; ?>
</div>
