<?php
/**
 * Jednorazowo (2026-12-15): opisy sklepu dla 3 wędek Larus (Viva Fish) – teksty GPT poprawione (bez linków źródeł, gramatury właściciela),
 * a dotychczasowe opisy (z ręcznymi poprawkami właściciela) przeniesione do _pb_allegro_opis (feed Allegro → oferty Allegro).
 * Idempotentne: _pb_allegro_opis ustawiany tylko, gdy pusty. Metoda (pa_metoda) i opis Google z pliku .json.
 */
defined( 'ABSPATH' ) || exit;
$O = json_decode( file_get_contents( __DIR__ . '/larus-vivafish-opisy-2026-12-15.json' ), true );
foreach ( $O as $sku => $d ) {
	$id = wc_get_product_id_by_sku( $sku ); $p = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) { WP_CLI::warning( "$sku – brak" ); continue; }
	if ( '' === (string) $p->get_meta( '_pb_allegro_opis' ) ) $p->update_meta_data( '_pb_allegro_opis', $p->get_description() ); // stary opis → Allegro
	$p->set_description( $d['opis'] );
	if ( $d['seo_d'] ) $p->update_meta_data( 'rank_math_description', $d['seo_d'] );
	$at = array();
	foreach ( $p->get_attributes() as $k => $a ) {
		$n = clone $a;
		if ( 'pa_metoda' === $k ) $n->set_options( array_map( function ( $m ) { $t = get_term_by( 'name', $m, 'pa_metoda' ); return $t ? (int) $t->term_id : 0; }, $d['metody'] ) );
		$at[ $k ] = $n;
	}
	$p->set_attributes( $at ); $p->save();
	wp_set_object_terms( $id, array_map( function ( $m ) { return get_term_by( 'name', $m, 'pa_metoda' )->term_id; }, $d['metody'] ), 'pa_metoda' );
	WP_CLI::log( "#$id $sku: opis sklepu nowy, Allegro = poprzedni (" . mb_strlen( wp_strip_all_tags( $p->get_meta( '_pb_allegro_opis' ) ) ) . ' zn.), metoda: ' . $p->get_attribute( 'pa_metoda' ) );
}
