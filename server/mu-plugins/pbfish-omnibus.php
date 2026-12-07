<?php
/**
 * Plugin Name: PB Fish – Omnibus (najniższa cena z 30 dni przed obniżką)
 * Description: Zapisuje historię cen produktów i wariantów (meta _pb_ceny) przy każdej zmianie ceny. Gdy produkt dostaje cenę
 *              promocyjną, w dniu startu promocji wylicza najniższą cenę z 30 dni PRZED obniżką (_pb_omnibus, stała do końca promocji)
 *              i pokazuje ją przy cenie: „Najniższa cena z 30 dni przed obniżką: X zł”. Nowe produkty (<30 dni) – najniższa od dodania.
 *              Wersja 2026-12-07.
 */
defined( 'ABSPATH' ) || exit;

const PBFISH_OMNI_DNI = 30;

function pbfish_omni_zapisz( $p ) {
	if ( ! $p instanceof WC_Product || $p->is_type( array( 'variable', 'grouped', 'external' ) ) ) return;
	$id = $p->get_id(); if ( ! $id ) return;
	$cena = (float) $p->get_price( 'edit' );
	if ( $cena <= 0 ) return;
	$h = get_post_meta( $id, '_pb_ceny', true ); $h = is_array( $h ) ? $h : array();
	$teraz = time();
	$ost = end( $h );
	if ( ! $ost || abs( (float) $ost[1] - $cena ) > 0.001 ) {
		$h[] = array( $teraz, $cena );
		// porządki: zostaw 180 dni + ostatni wpis sprzed tego okresu (potrzebny do okna 30 dni)
		$granica = $teraz - 180 * DAY_IN_SECONDS; $nowe = array(); $przed = null;
		foreach ( $h as $w ) { if ( $w[0] < $granica ) $przed = $w; else $nowe[] = $w; }
		if ( $przed ) array_unshift( $nowe, $przed );
		update_post_meta( $id, '_pb_ceny', $nowe );
		$h = $nowe;
	}
	// promocja: start / koniec
	$w_promo = $p->is_on_sale( 'edit' );
	$od = (int) get_post_meta( $id, '_pb_promo_od', true );
	if ( $w_promo && ! $od ) {
		$od = $p->get_date_on_sale_from( 'edit' ) ? min( $teraz, $p->get_date_on_sale_from( 'edit' )->getTimestamp() ) : $teraz;
		update_post_meta( $id, '_pb_promo_od', $od );
		update_post_meta( $id, '_pb_omnibus', pbfish_omni_najnizsza( $h, $od, (float) $p->get_regular_price( 'edit' ) ) );
	} elseif ( ! $w_promo && $od ) {
		delete_post_meta( $id, '_pb_promo_od' ); delete_post_meta( $id, '_pb_omnibus' );
	}
}
/** Najniższa cena obowiązująca w oknie [start−30 dni, start) – z historii; brak historii = cena regularna. */
function pbfish_omni_najnizsza( array $h, $start, $regularna ) {
	$okno = $start - PBFISH_OMNI_DNI * DAY_IN_SECONDS; $min = null; $przed = null;
	foreach ( $h as $w ) {
		if ( $w[0] >= $start ) continue;            // od startu obniżki – już cena promocyjna
		if ( $w[0] < $okno ) { $przed = $w; continue; } // cena obowiązująca na początku okna
		$min = null === $min ? (float) $w[1] : min( $min, (float) $w[1] );
	}
	if ( $przed ) $min = null === $min ? (float) $przed[1] : min( $min, (float) $przed[1] );
	return null === $min ? ( $regularna > 0 ? $regularna : '' ) : $min;
}
add_action( 'woocommerce_after_product_object_save', 'pbfish_omni_zapisz', 20 );

// ---------- Wyświetlanie przy cenie (karta produktu, wariant, listy produktów) ----------
add_filter( 'woocommerce_get_price_html', function ( $html, $p ) {
	if ( is_admin() && ! wp_doing_ajax() ) return $html;
	if ( ! $p instanceof WC_Product || $p->is_type( 'variable' ) || ! $p->is_on_sale() ) return $html;
	$o = get_post_meta( $p->get_id(), '_pb_omnibus', true );
	if ( '' === $o || null === $o ) return $html;
	$o = wc_get_price_to_display( $p, array( 'price' => (float) $o ) );
	return $html . '<span class="pb-omnibus">Najniższa cena z 30 dni przed obniżką: ' . wc_price( $o ) . '</span>';
}, 20, 2 );
add_action( 'wp_head', function () { ?>
<style>.pb-omnibus { display:block; font-size:12px; font-weight:400; color:#5d6f78; line-height:1.35; margin-top:2px; } .pb-omnibus .amount { font-weight:600; color:#5d6f78 !important; font-size:12px !important; }</style>
<?php } );
