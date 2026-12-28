<?php
/** CSV upload forms for the Danea catalogs. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p><?php esc_html_e( 'Usa il modello del catalogo che vuoi importare. Salva il file in UTF-8 e mantieni le intestazioni.', 'bricosat-group' ); ?></p>
<p><?php esc_html_e( 'I codici devono essere univoci nel catalogo scelto. Se il file contiene un duplicato o una riga non valida, l’importazione si interrompe senza salvare alcuna voce.', 'bricosat-group' ); ?></p>
<p><?php esc_html_e( 'Misura e immagine sono facoltative. Per l’immagine usa l’ID di un file già presente nella Libreria media. Indica la capacità per tutti i box e per le confezioni a quantità fissa.', 'bricosat-group' ); ?></p>
<p><?php esc_html_e( 'Per entrambi i cataloghi, la colonna facoltativa qta_fissa accetta 1 per una quantità fissa e 0 per una capacità massima.', 'bricosat-group' ); ?></p>
<div class="ek00-import-catalogs">
	<?php foreach ( array( 'confezioni' => __( 'Confezioni', 'bricosat-group' ), 'box' => __( 'Box', 'bricosat-group' ) ) as $name => $label ) : ?>
		<form class="card" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" aria-labelledby="<?php echo esc_attr( 'ek00-import-' . $name ); ?>">
			<h2 id="<?php echo esc_attr( 'ek00-import-' . $name ); ?>"><?php echo esc_html( $label ); ?></h2>
			<p><a href="<?php echo esc_url( plugins_url( 'assets/csv/' . $name . '.csv', BRICOSAT_PRODUCT_GROUPS_FILE ) ); ?>" download><?php esc_html_e( 'Scarica il modello CSV', 'bricosat-group' ); ?></a></p>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT_ACTION ); ?>">
			<input type="hidden" name="catalog" value="<?php echo esc_attr( $name ); ?>">
			<?php wp_nonce_field( self::IMPORT_ACTION . '_' . $name, '_wpnonce_' . $name, false ); ?>
			<p>
				<label for="<?php echo esc_attr( 'ek00-file-' . $name ); ?>"><?php esc_html_e( 'File CSV', 'bricosat-group' ); ?></label>
				<input type="file" id="<?php echo esc_attr( 'ek00-file-' . $name ); ?>" name="catalog_csv" accept=".csv,text/csv" required>
			</p>
			<?php submit_button( __( 'Importa CSV', 'bricosat-group' ), 'primary', 'import_' . $name, false ); ?>
		</form>
	<?php endforeach; ?>
</div>
