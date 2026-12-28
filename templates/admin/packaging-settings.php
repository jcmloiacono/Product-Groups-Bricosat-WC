<?php
/** WooCommerce packaging settings. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 id="ek00-packaging-heading">Confezioni Danea</h1>
	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Cataloghi Danea', 'bricosat-group' ); ?>">
		<?php foreach ( array( 'confezioni' => __( 'Confezioni', 'bricosat-group' ), 'box' => __( 'Box', 'bricosat-group' ), 'import' => __( 'Import', 'bricosat-group' ) ) as $name => $label ) : ?>
			<a href="<?php echo esc_url( self::url( $name ) ); ?>" class="nav-tab<?php echo $tab === $name ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $name ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php if ( $notice ) : ?>
		<div class="notice <?php echo $notice['error'] ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( 'import' === $tab ) : ?>
		<?php require __DIR__ . '/packaging-import.php'; ?>
	</div>
		<?php return; ?>
	<?php endif; ?>
	<?php if ( $is_box ) : ?>
		<p>Usa gli stessi codici di <strong>Libero 2</strong> in Danea. Per un articolo con più box, separa i codici con un punto e virgola, ad esempio <code>BOX25;BOX100</code>.</p>
	<?php else : ?>
		<p>Usa gli stessi codici di <strong>Libero 1</strong> in Danea. Per un articolo con più confezioni, separa i codici con un punto e virgola, ad esempio <code>BC1;BC2;B1</code>.</p>
		<p>Il supplemento viene aggiunto a ogni confezione, con la stessa impostazione fiscale del prezzo del prodotto.</p>
	<?php endif; ?>
	<form id="ek00-packaging-catalog" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE_ACTION ); ?>">
		<input type="hidden" name="catalog" value="<?php echo esc_attr( $tab ); ?>">
		<input type="hidden" name="catalog_revision" value="<?php echo esc_attr( $revision ); ?>">
		<input type="hidden" name="rows">
		<?php wp_nonce_field( self::SAVE_ACTION . '_' . $tab, '_wpnonce_' . $tab ); ?>
		<div class="ek00-packaging-toolbar">
			<button type="button" class="button" id="ek00-add-packaging"><?php echo esc_html( $is_box ? __( 'Aggiungi box', 'bricosat-group' ) : __( 'Aggiungi confezione', 'bricosat-group' ) ); ?></button>
			<button type="button" class="button" id="ek00-remove-selected" disabled><?php esc_html_e( 'Rimuovi selezionati', 'bricosat-group' ); ?></button>
			<?php submit_button( null, 'primary', 'submit', false ); ?>
		</div>
		<p class="ek00-packaging-feedback" id="ek00-packaging-feedback" role="status" data-pending="<?php esc_attr_e( 'Modifiche in attesa. Seleziona «Salva le modifiche» per applicarle al catalogo.', 'bricosat-group' ); ?>" data-removed="<?php esc_attr_e( 'Voci rimosse dalla tabella. Salva le modifiche per confermare.', 'bricosat-group' ); ?>"></p>
		<div class="ek00-packaging-table-scroll" role="region" aria-labelledby="ek00-packaging-heading" tabindex="0">
			<table class="widefat striped" id="ek00-packaging-settings">
				<thead>
					<tr>
						<th scope="col" class="ek00-packaging-check">
							<?php /* translators: %s: catalog code. */ ?>
							<input type="checkbox" id="ek00-select-all" aria-label="<?php esc_attr_e( 'Seleziona tutte le voci', 'bricosat-group' ); ?>" data-row-label="<?php esc_attr_e( 'Seleziona %s', 'bricosat-group' ); ?>"<?php disabled( ! $rows ); ?>>
						</th>
						<th scope="col"><?php esc_html_e( 'Immagine', 'bricosat-group' ); ?></th>
						<th scope="col">Codice</th>
						<th scope="col"><?php esc_html_e( 'Misura', 'bricosat-group' ); ?></th>
						<th scope="col">Descrizione</th>
						<th scope="col"><?php echo esc_html( $is_box ? __( 'Qtà prodotti per box', 'bricosat-group' ) : __( 'Qtà prodotti per confezione', 'bricosat-group' ) ); ?></th>
						<th scope="col"><?php echo esc_html( $price_label ); ?> (<?php echo esc_html( get_woocommerce_currency() ); ?>)</th>
						<th scope="col" class="ek00-packaging-actions"><?php esc_html_e( 'Azioni', 'bricosat-group' ); ?></th>
					</tr>
				</thead>
				<tbody data-next="<?php echo esc_attr( count( $rows ) ); ?>">
					<?php foreach ( $rows as $index => $row ) { self::row( $index, $row, $is_box ); } ?>
				</tbody>
			</table>
		</div>
		<template id="ek00-packaging-row"><?php self::row( '__index__', array(), $is_box ); ?></template>
	</form>
	<?php require __DIR__ . '/packaging-editor.php'; ?>
</div>
