<?php
/** Editable row in packaging settings. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<tr>
	<td><input type="text" name="<?php echo esc_attr( $name . '[code]' ); ?>" value="<?php echo esc_attr( $row['code'] ?? '' ); ?>" maxlength="32" aria-label="Codice" placeholder="BC1"></td>
	<td><input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[description]' ); ?>" value="<?php echo esc_attr( $row['description'] ?? '' ); ?>" aria-label="Descrizione"></td>
	<td><input type="text" inputmode="decimal" name="<?php echo esc_attr( $name . '[surcharge]' ); ?>" value="<?php echo esc_attr( $surcharge ); ?>" aria-label="Supplemento unitario" placeholder="0,50"></td>
	<td><button type="button" class="button-link-delete" data-remove-packaging>Rimuovi</button></td>
</tr>
