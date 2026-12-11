<?php
/** WooCommerce packaging settings. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 id="ek00-packaging-heading">Confezioni Danea</h1>
	<p>Usa gli stessi codici di <strong>Libero 1</strong> in Danea. Per un articolo con più confezioni, separa i codici con un punto e virgola, ad esempio <code>BC1;BC2;B1</code>.</p>
	<p>Il supplemento viene aggiunto a ogni unità, con la stessa impostazione fiscale del prezzo del prodotto.</p>
	<?php settings_errors(); ?>
	<form id="ek00-packaging-catalog" method="post" action="options.php">
		<?php settings_fields( Evoklima_Packaging::OPTION ); ?>
		<input type="hidden" name="<?php echo esc_attr( Evoklima_Packaging::OPTION ); ?>[_empty]" value="">
		<div class="ek00-packaging-table-scroll" role="region" aria-labelledby="ek00-packaging-heading" tabindex="0">
			<table class="widefat striped" id="ek00-packaging-settings">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Immagine', 'bricosat-group' ); ?></th>
						<th scope="col">Codice</th>
						<th scope="col"><?php esc_html_e( 'Misura', 'bricosat-group' ); ?></th>
						<th scope="col">Descrizione</th>
						<th scope="col">Supplemento unitario (<?php echo esc_html( get_woocommerce_currency() ); ?>)</th>
						<th scope="col" class="ek00-packaging-actions"><?php esc_html_e( 'Azioni', 'bricosat-group' ); ?></th>
					</tr>
				</thead>
				<tbody data-next="<?php echo esc_attr( count( $rows ) ); ?>">
					<?php foreach ( $rows as $index => $row ) { self::row( $index, $row ); } ?>
				</tbody>
			</table>
		</div>
		<template id="ek00-packaging-row"><?php self::row( '__index__', array() ); ?></template>
		<p><button type="button" class="button" id="ek00-add-packaging">Aggiungi confezione</button></p>
		<?php submit_button(); ?>
	</form>
	<?php require __DIR__ . '/packaging-editor.php'; ?>
</div>
