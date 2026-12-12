<?php
/**
 * Jednorazowo (2026-12-12): szkice 3 nowych produktów z zamówienia Iron Wolf (przyjazd ok. 18.12) – towar „w drodze”
 * (stan 0 + _pb_w_drodze → przedsprzedaż do 7 dni). Opisy: nowe-iron-wolf-2026-12-12.json (GPT, sprawdzone).
 * Kiwok MAGNESIUM: sprzedaż na sztuki (9,90 zł), warianty 0,4 / 0,7 g (z paczki 10 szt. → 10 szt. w drodze).
 * Koszt zakupu (COGS) i zdjęcia – z katalogu /z (scratchpad, poza repo). Idempotentne: istniejące SKU pomijane.
 * Uruchomienie: docker compose run --rm -v <katalog>:/z cli wp eval-file /setup/jednorazowe/nowe-iron-wolf-2026-12-12.php
 */
defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$O = json_decode( file_get_contents( __DIR__ . '/nowe-iron-wolf-2026-12-12.json' ), true );
$K = json_decode( (string) @file_get_contents( '/z/koszty.json' ), true ) ?: array();

function pbi_cat( $slug ) { $t = get_term_by( 'slug', $slug, 'product_cat' ); return $t ? (int) $t->term_id : 0; }
function pbi_term( $tax, $name ) {
	$t = get_term_by( 'name', $name, $tax );
	if ( $t ) return (int) $t->term_id;
	$r = wp_insert_term( $name, $tax );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
}
function pbi_attr( $tax, $vals, $pos, $variation = false ) {
	$a = new WC_Product_Attribute();
	$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
	$a->set_name( $tax );
	$a->set_options( array_map( function ( $v ) use ( $tax ) { return pbi_term( $tax, $v ); }, (array) $vals ) );
	$a->set_position( $pos ); $a->set_visible( true ); $a->set_variation( $variation );
	return $a;
}
function pbi_zdjecie( $plik, $alt, $post ) {
	$src = '/z/up/' . $plik . '.jpg';
	$tmp = wp_tempnam( $plik ); copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $plik . '.jpg', 'tmp_name' => $tmp ), $post, $alt );
	if ( is_wp_error( $id ) ) { WP_CLI::warning( $plik . ': ' . $id->get_error_message() ); return 0; }
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}
function pbi_wspolne( $p, $d, $fraza ) {
	$id = $p->get_id();
	if ( $d['podtytul'] ) update_post_meta( $id, '_pb_podtytul', $d['podtytul'] );
	update_post_meta( $id, 'rank_math_title', $d['seo_t'] );
	update_post_meta( $id, 'rank_math_description', $d['seo_d'] );
	update_post_meta( $id, 'rank_math_focus_keyword', $fraza );
	update_post_meta( $id, '_pb_seo_wlasne', 1 );
	$b = get_term_by( 'slug', 'iron-wolf', 'product_brand' );
	if ( $b ) wp_set_object_terms( $id, array( (int) $b->term_id ), 'product_brand' );
}
function pbi_w_drodze( $p, $ile ) {
	$p->update_meta_data( '_pb_w_drodze', $ile );
	$p->update_meta_data( '_pb_w_drodze_dni', 7 );
}

// ---- Multiplikatory ----
$M = array(
	array( 'sku' => 'RT-IN070', 'cena' => '269.90', 'model' => 'INLINE-X', 'd' => $O[0], 'w_drodze' => 2,
		'zdj' => array( 'multiplikator-podlodowy-iron-wolf-inline-x-70-mm' => 'Multiplikator podlodowy Iron Wolf INLINE-X 70 mm',
			'multiplikator-inline-x-iron-wolf-z-boku' => 'Multiplikator Iron Wolf INLINE-X z boku',
			'multiplikator-iron-wolf-inline-x-tyl' => 'Multiplikator Iron Wolf INLINE-X – tył',
			'multiplikator-podlodowy-inline-x-szpula-cnc' => 'Multiplikator INLINE-X – szpula CNC i korbka',
			'multiplikator-iron-wolf-inline-x-parametry' => 'Multiplikator Iron Wolf INLINE-X – parametry' ) ),
	array( 'sku' => 'RT-FB070', 'cena' => '229.90', 'model' => 'FREE BRAKE', 'd' => $O[1], 'w_drodze' => 2,
		'zdj' => array( 'multiplikator-podlodowy-iron-wolf-free-brake-70-mm' => 'Multiplikator podlodowy Iron Wolf FREE BRAKE 70 mm',
			'multiplikator-free-brake-iron-wolf-z-boku' => 'Multiplikator Iron Wolf FREE BRAKE z boku',
			'multiplikator-free-brake-hamulec-magnetyczny' => 'FREE BRAKE – regulacja hamulca magnetycznego',
			'multiplikator-free-brake-przycisk-wolnej-szpuli' => 'FREE BRAKE – przycisk wolnej szpuli',
			'multiplikator-free-brake-galka-korbki' => 'FREE BRAKE – gałka korbki',
			'multiplikator-iron-wolf-free-brake-zestawienie' => 'Multiplikator Iron Wolf FREE BRAKE – zbliżenia' ) ),
);
foreach ( $M as $m ) {
	if ( wc_get_product_id_by_sku( $m['sku'] ) ) { WP_CLI::log( $m['sku'] . ' już jest – pomijam' ); continue; }
	$p = new WC_Product_Simple();
	$p->set_name( $m['d']['nazwa'] ); $p->set_status( 'draft' ); $p->set_sku( $m['sku'] );
	$p->set_regular_price( $m['cena'] ); $p->set_manage_stock( true ); $p->set_stock_quantity( 0 ); $p->set_backorders( 'yes' );
	$p->set_description( $m['d']['opis'] ); $p->set_short_description( '' ); $p->set_weight( '0.3' );
	$p->set_category_ids( array( pbi_cat( 'kolowrotki-podlodowe' ) ) );
	$p->set_attributes( array( 'pa_marka' => pbi_attr( 'pa_marka', 'Iron Wolf', 0 ), 'pa_model' => pbi_attr( 'pa_model', $m['model'], 1 ),
		'pa_metoda' => pbi_attr( 'pa_metoda', array( 'Na balansówki', 'Na blaszki', 'Na cykady VIB' ), 2 ) ) );
	if ( isset( $K[ $m['sku'] ] ) ) $p->set_cogs_value( (float) $K[ $m['sku'] ] );
	pbi_w_drodze( $p, $m['w_drodze'] );
	$id = $p->save();
	$img = array(); foreach ( $m['zdj'] as $f => $alt ) $img[] = pbi_zdjecie( $f, $alt, $id );
	$img = array_values( array_filter( $img ) );
	$p->set_image_id( array_shift( $img ) ); $p->set_gallery_image_ids( $img ); $p->save();
	pbi_wspolne( $p, $m['d'], 'multiplikator podlodowy' );
	WP_CLI::log( "#$id {$m['sku']} {$m['d']['nazwa']}" );
}

// ---- Kiwok MAGNESIUM – produkt z wariantami 0,4 / 0,7 g, sprzedaż na sztuki ----
$WAR = array( 'SR-ME12004' => '0,4 g', 'SR-ME12007' => '0,7 g' );
if ( wc_get_product_id_by_sku( 'SR-ME12004' ) ) {
	WP_CLI::log( 'Kiwok już jest – pomijam' );
} else {
	$d = $O[2];
	$p = new WC_Product_Variable();
	$p->set_name( $d['nazwa'] ); $p->set_status( 'draft' ); $p->set_description( $d['opis'] ); $p->set_short_description( '' );
	$p->set_category_ids( array( pbi_cat( 'akcesoria-wedkarskie' ) ) );
	$p->set_attributes( array( 'pa_marka' => pbi_attr( 'pa_marka', 'Iron Wolf', 0 ), 'pa_model' => pbi_attr( 'pa_model', 'MAGNESIUM', 1 ),
		'pa_dlugosc' => pbi_attr( 'pa_dlugosc', '120 mm', 2 ), 'pa_metoda' => pbi_attr( 'pa_metoda', 'Na mormyszkę', 3 ),
		'pa_waga' => pbi_attr( 'pa_waga', array_values( $WAR ), 4, true ) ) );
	$id = $p->save();
	$sz = array(); $op = array();
	foreach ( $WAR as $sku => $w ) {
		$g = str_replace( array( ',', ' g' ), array( '-', '' ), $w );
		$sz[ $sku ] = pbi_zdjecie( "kiwok-iron-wolf-magnesium-$g-g-sztuka", "Kiwok podlodowy Iron Wolf MAGNESIUM 120 mm $w", $id );
		$op[ $sku ] = pbi_zdjecie( "kiwok-magnesium-$g-g-opakowanie", "Opakowanie 10 kiwoków MAGNESIUM $w – przedmiotem sprzedaży jest 1 sztuka", $id );
	}
	foreach ( $WAR as $sku => $w ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $id ); $v->set_sku( $sku ); $v->set_regular_price( '9.90' );
		$v->set_attributes( array( 'pa_waga' => get_term( pbi_term( 'pa_waga', $w ), 'pa_waga' )->slug ) );
		$v->set_manage_stock( true ); $v->set_stock_quantity( 0 ); $v->set_backorders( 'yes' ); $v->set_weight( '0.05' );
		$v->set_image_id( $sz[ $sku ] );
		if ( isset( $K[ $sku ] ) ) $v->set_cogs_value( (float) $K[ $sku ] );
		pbi_w_drodze( $v, 10 );
		$v->save();
	}
	$p = wc_get_product( $id );
	$p->set_image_id( $sz['SR-ME12004'] );
	$p->set_gallery_image_ids( array_values( array_filter( array( $sz['SR-ME12007'], $op['SR-ME12004'], $op['SR-ME12007'] ) ) ) );
	$p->save();
	WC_Product_Variable::sync( $id );
	pbi_wspolne( $p, $d, 'kiwok podlodowy' );
	WP_CLI::log( "#$id kiwok MAGNESIUM (SR-ME12004 / SR-ME12007)" );
}
