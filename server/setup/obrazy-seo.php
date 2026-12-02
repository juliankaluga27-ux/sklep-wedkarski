<?php
/**
 * Nazwy plików i opisy alt zdjęć produktów pod SEO (po polsku, zróżnicowane, z „na okonia/okonie” od czasu do czasu).
 * Wspólne reguły dla jednorazowej zmiany nazw (setup/jednorazowe/zdjecia-polskie-nazwy-2026-12-02.php) i dla nowych zdjęć.
 * Zasada Google: alt ma opisywać zdjęcie, krótko i różnie dla każdego zdjęcia; fraza kluczowa tylko tam, gdzie pasuje.
 */
function pbo_baza( $p ) { return preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0]; }
function pbo_czy_przyneta( $p ) { return has_term( array( 'balansowki', 'blachy-podlodowe', 'przynety-vib' ), 'product_cat', $p->get_id() ); }
// Zdjęcia produktu z rolą: główne / wariant / galeria (numer)
function pbo_zdjecia( $p ) {
	$z = array(); $baza = pbo_baza( $p );
	if ( $p->get_image_id() ) $z[ $p->get_image_id() ] = array( 'rola' => 'glowne', 'n' => 1 );
	if ( $p->is_type( 'variable' ) ) foreach ( $p->get_children() as $cid ) {
		$t = get_post_thumbnail_id( $cid ); $c = wc_get_product( $cid );
		if ( $t && ! isset( $z[ $t ] ) ) $z[ $t ] = array( 'rola' => 'wariant', 'n' => 1, 'waga' => $c ? $c->get_meta( '_pb_waga' ) : '' );
	}
	$n = 2; foreach ( $p->get_gallery_image_ids() as $g ) if ( ! isset( $z[ $g ] ) ) $z[ $g ] = array( 'rola' => 'galeria', 'n' => $n++ );
	return $z;
}
// Alt i nazwa pliku dla zdjęcia. $i = indeks produktu (różnicowanie: co trzeci produkt „na okonia” w głównym zdjęciu).
function pbo_opis( $p, $rola, $n, $waga, $i ) {
	$b = pbo_baza( $p ); $prz = pbo_czy_przyneta( $p );
	switch ( $rola ) {
		case 'wariant': $alt = trim( $b . ' ' . $waga ) . ( $prz && $i % 2 ? ' – przynęta na okonia' : '' ); break;
		case 'galeria':
			if ( $n === 2 ) $alt = $b . ( $prz ? ' – przynęta podlodowa na okonie' : ' – szczegóły' );
			elseif ( $n === 3 ) $alt = $b . ' – zbliżenie';
			else $alt = $b . ' – zdjęcie ' . $n;
			break;
		default: $alt = $b . ( $i % 3 === 1 ? ( $prz ? ' na okonia' : ' – sprzęt na okonia' ) : '' );
	}
	// Nazwa pliku: krótsza niż alt (bez „podlodowa”), dopisek wg roli, ucięcie tylko na granicy słowa.
	$fb = preg_replace( '/\s(podlodowa|podlodowy|podlodowe)\b/u', '', $b );
	switch ( $rola ) {
		case 'wariant': $suf = $waga . ( $prz && $i % 2 ? ' na okonia' : '' ); break;
		case 'galeria': $suf = $n === 2 ? ( $prz ? 'na okonie' : 'szczegoly' ) : ( $n === 3 ? 'zblizenie' : 'zdjecie ' . $n ); break;
		default: $suf = $i % 3 === 1 ? 'na okonia' : '';
	}
	$slug = function ( $t ) { return trim( preg_replace( '/-+/', '-', sanitize_title( remove_accents( str_replace( array( '/', '–', '"', '″', ',' ), ' ', $t ) ) ) ), '-' ); };
	$plik = $slug( $fb ); $s2 = $slug( $suf );
	$max  = 95 - ( $s2 ? strlen( $s2 ) + 1 : 0 );
	if ( strlen( $plik ) > $max ) $plik = substr( $plik, 0, strrpos( substr( $plik, 0, $max ), '-' ) );
	return array( 'alt' => $alt, 'plik' => $plik . ( $s2 ? '-' . $s2 : '' ) );
}
