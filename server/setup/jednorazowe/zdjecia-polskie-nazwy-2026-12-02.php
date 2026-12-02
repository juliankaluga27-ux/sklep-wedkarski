<?php
/**
 * Jednorazowo (2026-12-02): polskie, zróżnicowane nazwy plików zdjęć produktów (zamiast litewskich od dostawcy)
 * + opisy alt dla wszystkich zdjęć produktów. Nowe pliki = nowe załączniki (miniatury WebP), stare usuwane,
 * referencje podmieniane w produktach, wariantach i miniaturach kategorii.
 * Uruchomienie: wp eval-file /setup/jednorazowe/zdjecia-polskie-nazwy-2026-12-02.php
 */
require_once '/setup/obrazy-seo.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$OBCE = '/svytuok|balansyras|blizge|meskere|ziemin|rite|seliav|zukl|specializ|spiningel|galiuk|^\d+_\d+x\d+|^\d+[-_.]|dez-|vib-iron|^[a-z]{2,4}-?\d/i';

$prods = wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ), 'orderby' => 'ID', 'order' => 'ASC' ) );
$zamiany = 0; $alty = 0; $mapa = array();
foreach ( $prods as $idx => $p ) {
	foreach ( pbo_zdjecia( $p ) as $old => $info ) {
		$o = pbo_opis( $p, $info['rola'], $info['n'], $info['waga'] ?? '', $idx );
		$plik = get_attached_file( $old );
		$nowy = $old;
		if ( $plik && file_exists( $plik ) && preg_match( $OBCE, basename( $plik ) ) ) {
			$ext = strtolower( pathinfo( $plik, PATHINFO_EXTENSION ) );
			$tmp = wp_tempnam( $o['plik'] ); copy( $plik, $tmp );
			$nowy = media_handle_sideload( array( 'name' => $o['plik'] . '.' . $ext, 'tmp_name' => $tmp ), 0, $o['alt'] );
			if ( is_wp_error( $nowy ) ) { WP_CLI::warning( basename( $plik ) . ': ' . $nowy->get_error_message() ); $nowy = $old; }
			else { $mapa[ $old ] = $nowy; $zamiany++; }
		}
		update_post_meta( $nowy, '_wp_attachment_image_alt', $o['alt'] );
		wp_update_post( array( 'ID' => $nowy, 'post_title' => $o['alt'] ) );
		$alty++;
	}
}
// podmiana referencji
if ( $mapa ) {
	$sw = function ( $id ) use ( $mapa ) { return $mapa[ (int) $id ] ?? $id; };
	foreach ( wc_get_products( array( 'limit' => -1, 'type' => array( 'simple', 'variable', 'variation' ), 'status' => array( 'publish', 'draft', 'private' ) ) ) as $p ) {
		$zm = false;
		if ( isset( $mapa[ (int) $p->get_image_id() ] ) ) { $p->set_image_id( $mapa[ (int) $p->get_image_id() ] ); $zm = true; }
		$g = $p->get_gallery_image_ids(); $g2 = array_map( $sw, $g );
		if ( $g2 != $g ) { $p->set_gallery_image_ids( $g2 ); $zm = true; }
		if ( $zm ) $p->save();
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) {
		$th = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		if ( isset( $mapa[ $th ] ) ) update_term_meta( $t->term_id, 'thumbnail_id', $mapa[ $th ] );
	}
	foreach ( array_keys( $mapa ) as $old ) wp_delete_attachment( $old, true );
}
WP_CLI::success( "Nowe nazwy plików: $zamiany, opisy alt: $alty." );
