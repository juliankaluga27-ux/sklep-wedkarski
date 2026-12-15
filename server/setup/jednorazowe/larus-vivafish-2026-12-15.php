<?php
/**
 * Jednorazowo (2026-12-15): 3 wędki Larus z proformy Viva Fish 39/2026 (dostawa pt 18.12) – towar „w drodze” (stan 0, 5 szt., wysyłka do 6 dni).
 * Ceny: koszt brutto ×2 → x4,90/x9,90 (decyzja właściciela). Zdjęcia dealerów (x-fish.pl, zvejoklis.lt – Platinum Spirit: zdjęcia wersji M 63).
 * Opisy tylko z faktów dealerów (Spiritual: średnia sztywność, większe blaszki, 60 cm; Platinum Spirit: carbon, 2 części). Koszt (COGS) z /z/koszty.json.
 * Paczki: Platinum Spirit 50x8x8 (Paczkomat, 2 części), Spiritual 80x8x8 (kurier) – do sprawdzenia przez właściciela 18.12.
 * Idempotentne: istniejące SKU pomijane. Uruchomienie: docker compose run --rm -v <katalog>:/z cli wp eval-file /setup/jednorazowe/larus-vivafish-2026-12-15.php
 */
defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$K = json_decode( (string) @file_get_contents( '/z/koszty.json' ), true ) ?: array();
function plv_cat( $s ) { $t = get_term_by( 'slug', $s, 'product_cat' ); return $t ? (int) $t->term_id : 0; }
function plv_term( $tax, $n ) { $t = get_term_by( 'name', $n, $tax ); if ( $t ) return (int) $t->term_id; $r = wp_insert_term( $n, $tax ); return is_wp_error( $r ) ? 0 : (int) $r['term_id']; }
function plv_attr( $tax, $vals, $pos ) { $a = new WC_Product_Attribute(); $a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) ); $a->set_name( $tax );
	$a->set_options( array_map( function ( $v ) use ( $tax ) { return plv_term( $tax, $v ); }, (array) $vals ) ); $a->set_position( $pos ); $a->set_visible( true ); $a->set_variation( false ); return $a; }
function plv_img( $plik, $alt, $post ) {
	static $cache = array();
	if ( isset( $cache[ $plik ] ) ) return $cache[ $plik ];
	$tmp = wp_tempnam( $plik ); copy( "/z/up/$plik.jpg", $tmp );
	$id = media_handle_sideload( array( 'name' => "$plik.jpg", 'tmp_name' => $tmp ), $post, $alt );
	if ( is_wp_error( $id ) ) { WP_CLI::warning( $id->get_error_message() ); return 0; }
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $cache[ $plik ] = (int) $id;
}
function plv_tab( array $w ) { $h = '<h3>Specyfikacja</h3><table><tbody>'; foreach ( $w as $k => $v ) $h .= '<tr><td><strong>' . $k . '</strong></td><td>' . $v . '</td></tr>'; return $h . '</tbody></table>'; }
function plv_faq( array $f ) { $h = '<h3>Najczęstsze pytania</h3>'; foreach ( $f as $q => $a ) $h .= '<p><strong>' . $q . '</strong><br>' . $a . '</p>'; return $h; }

$FAQ_KOL = array( 'Jaki kołowrotek pasuje do tej wędki?' => 'Najlepiej mały, lekki kołowrotek podlodowy o płynnej pracy hamulca – dobrze wyważy krótką zimową wędkę i nie zmęczy ręki przy długim łowieniu.' );
$P = array(
	array( 'sku' => 'LAR-SPIR60M', 'cena' => '179.90', 'paczka' => '80x8x8', 'model' => 'Spiritual 60', 'dl' => '60 cm', 'metody' => array( 'Na blaszki' ),
		'nazwa' => 'Wędka podlodowa Larus Spiritual 60 cm Medium – do większych blaszek na okonia', 'podtytul' => 'Średnia sztywność, do większych blaszek',
		'zdj' => array( 'wedka-podlodowa-larus-spiritual-60-medium' => 'Wędka podlodowa Larus Spiritual 60 cm Medium' ),
		'opis' => '<h2>Wędka podlodowa Larus Spiritual 60 cm Medium</h2><p><strong>Larus Spiritual 60 Medium</strong> to wędka podlodowa litewskiej marki Larus, zaprojektowana przez wędkarzy łowiących spod lodu na Litwie. Ma średnią sztywność (Medium) i długość 60 cm – przeznaczona jest do łowienia okoni na <strong>większe blaszki</strong>, przy których liczy się pewne podbicie przynęty i kontrola jej opadu.</p><ul><li>Długość 60 cm – wygodna przy łowieniu na siedząco i na stojąco</li><li>Średnia sztywność (Medium) – do większych blaszek podlodowych</li><li>Litewska marka Larus</li></ul>'
			. plv_tab( array( 'Marka' => 'Larus', 'Model' => 'Spiritual 60', 'Długość' => '60 cm', 'Moc' => 'Medium', 'Przeznaczenie' => 'okoń – większe blaszki podlodowe' ) )
			. plv_faq( array( 'Do jakich przynęt jest Spiritual 60 Medium?' => 'Do większych blaszek podlodowych – średnia sztywność pozwala pewnie podbić cięższą blaszkę i zaciąć okonia. Do najlżejszych przynęt lepiej wybrać wędkę o mocy UL.' ) + $FAQ_KOL ),
		'seo_t' => 'Wędka podlodowa Larus Spiritual 60 cm Medium', 'seo_d' => 'Wędka podlodowa Larus Spiritual 60 cm Medium – średnia sztywność, do łowienia okoni na większe blaszki. Litewska marka, wysyłka z Polski.' ),
	array( 'sku' => 'LAR-PS63UL', 'cena' => '139.90', 'paczka' => '50x8x8', 'model' => 'Platinum Spirit 63', 'dl' => '63 cm', 'metody' => array( 'Na blaszki', 'Na mormyszkę' ),
		'nazwa' => 'Wędka podlodowa Larus Platinum Spirit 63 cm UL – carbon, 2-częściowa', 'podtytul' => 'Ultralekka, z włókna węglowego',
		'zdj' => array( 'wedka-podlodowa-larus-platinum-spirit-2-czesciowa' => 'Wędka podlodowa Larus Platinum Spirit z włókna węglowego', 'wedka-larus-platinum-spirit-rekojesc' => 'Wędka Larus Platinum Spirit – rękojeść' ),
		'opis' => '<h2>Wędka podlodowa Larus Platinum Spirit 63 cm UL</h2><p><strong>Larus Platinum Spirit 63 UL</strong> to dwuczęściowa wędka podlodowa z <strong>włókna węglowego</strong> litewskiej marki Larus. Wersja UL (ultra light) o długości 63 cm jest przeznaczona do najlżejszych przynęt na okonia – małych blaszek i mormyszki. Dwie części ułatwiają transport na łowisko.</p><ul><li>Blank z włókna węglowego</li><li>Konstrukcja 2-częściowa – wygodna w transporcie</li><li>Moc UL – do lekkich przynęt i delikatnych brań</li><li>Długość 63 cm</li></ul>'
			. plv_tab( array( 'Marka' => 'Larus', 'Model' => 'Platinum Spirit', 'Długość' => '63 cm', 'Moc' => 'UL (ultra light)', 'Blank' => 'włókno węglowe', 'Konstrukcja' => '2-częściowa' ) )
			. plv_faq( array( 'Platinum Spirit 63 UL czy 83 L?' => 'Wersja 63 cm UL jest lżejsza i krótsza – do najlżejszych przynęt i łowienia blisko otworu. Wersja 83 cm L ma większą moc i długość, wygodniejszą przy łowieniu na stojąco.' ) + $FAQ_KOL ),
		'seo_t' => 'Wędka podlodowa Larus Platinum Spirit 63 cm UL', 'seo_d' => 'Wędka podlodowa Larus Platinum Spirit 63 cm UL – carbon, 2-częściowa, do lekkich blaszek i mormyszki na okonia. Litewska marka.' ),
	array( 'sku' => 'LAR-PS83L', 'cena' => '149.90', 'paczka' => '50x8x8', 'model' => 'Platinum Spirit 83', 'dl' => '83 cm', 'metody' => array( 'Na blaszki', 'Na balansówki' ),
		'nazwa' => 'Wędka podlodowa Larus Platinum Spirit 83 cm L – carbon, 2-częściowa', 'podtytul' => 'Dłuższa, z włókna węglowego',
		'zdj' => array( 'wedka-podlodowa-larus-platinum-spirit-2-czesciowa' => 'Wędka podlodowa Larus Platinum Spirit z włókna węglowego', 'wedka-larus-platinum-spirit-rekojesc' => 'Wędka Larus Platinum Spirit – rękojeść' ),
		'opis' => '<h2>Wędka podlodowa Larus Platinum Spirit 83 cm L</h2><p><strong>Larus Platinum Spirit 83 L</strong> to dwuczęściowa wędka podlodowa z <strong>włókna węglowego</strong> litewskiej marki Larus. Wersja L (light) o długości 83 cm sprawdzi się przy łowieniu okoni na stojąco – na lekkie blaszki i balansówki. Dwie części ułatwiają transport na łowisko.</p><ul><li>Blank z włókna węglowego</li><li>Konstrukcja 2-częściowa – wygodna w transporcie</li><li>Moc L – do lekkich blaszek i balansówek</li><li>Długość 83 cm – wygodna na stojąco</li></ul>'
			. plv_tab( array( 'Marka' => 'Larus', 'Model' => 'Platinum Spirit', 'Długość' => '83 cm', 'Moc' => 'L (light)', 'Blank' => 'włókno węglowe', 'Konstrukcja' => '2-częściowa' ) )
			. plv_faq( array( 'Platinum Spirit 83 L czy 63 UL?' => 'Wersja 83 cm L jest dłuższa i mocniejsza – wygodna na stojąco, do lekkich blaszek i balansówek. Wersja 63 cm UL jest do najlżejszych przynęt i łowienia blisko otworu.' ) + $FAQ_KOL ),
		'seo_t' => 'Wędka podlodowa Larus Platinum Spirit 83 cm L', 'seo_d' => 'Wędka podlodowa Larus Platinum Spirit 83 cm L – carbon, 2-częściowa, do lekkich blaszek i balansówek na okonia. Wygodna na stojąco.' ),
);
$marka = get_term_by( 'slug', 'larus', 'product_brand' );
foreach ( $P as $d ) {
	if ( wc_get_product_id_by_sku( $d['sku'] ) ) { WP_CLI::log( $d['sku'] . ' już jest – pomijam' ); continue; }
	$p = new WC_Product_Simple();
	$p->set_name( $d['nazwa'] ); $p->set_status( 'draft' ); $p->set_sku( $d['sku'] ); $p->set_regular_price( $d['cena'] );
	$p->set_manage_stock( true ); $p->set_stock_quantity( 0 ); $p->set_backorders( 'yes' ); $p->set_weight( '0.35' );
	$p->set_description( $d['opis'] ); $p->set_short_description( '' );
	$p->set_category_ids( array_filter( array( plv_cat( 'wedki-podlodowe' ), plv_cat( 'wedki-larus' ) ) ) );
	$p->set_attributes( array( 'pa_marka' => plv_attr( 'pa_marka', 'Larus', 0 ), 'pa_model' => plv_attr( 'pa_model', $d['model'], 1 ),
		'pa_dlugosc' => plv_attr( 'pa_dlugosc', $d['dl'], 2 ), 'pa_metoda' => plv_attr( 'pa_metoda', $d['metody'], 3 ) ) );
	if ( isset( $K[ $d['sku'] ] ) ) $p->set_cogs_value( (float) $K[ $d['sku'] ] );
	$p->update_meta_data( '_pb_w_drodze', 5 ); $p->update_meta_data( '_pb_w_drodze_dni', 6 ); $p->update_meta_data( '_pb_paczka', $d['paczka'] );
	$p->update_meta_data( '_pb_podtytul', $d['podtytul'] );
	$p->update_meta_data( 'rank_math_title', $d['seo_t'] ); $p->update_meta_data( 'rank_math_description', $d['seo_d'] );
	$p->update_meta_data( 'rank_math_focus_keyword', 'wędka podlodowa larus' ); $p->update_meta_data( '_pb_seo_wlasne', 1 );
	$id = $p->save();
	$img = array(); foreach ( $d['zdj'] as $f => $alt ) $img[] = plv_img( $f, $alt, $id );
	$img = array_values( array_filter( $img ) ); $p->set_image_id( array_shift( $img ) ); $p->set_gallery_image_ids( $img ); $p->save();
	if ( $marka ) wp_set_object_terms( $id, array( (int) $marka->term_id ), 'product_brand' );
	WP_CLI::log( "#$id {$d['sku']} {$d['cena']} zł | {$d['nazwa']}" );
}
