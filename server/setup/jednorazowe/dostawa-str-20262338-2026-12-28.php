<?php
/**
 * Jednorazowo (2026-12-28): dostawa Straideris STR 20262338 – od razu na stanie (bez przedsprzedaży, decyzja właściciela).
 * Stany 17 istniejących SKU dodane osobno (wc_update_product_stock + _pb_korekty „dostawa Straideris STR 20262338”).
 * Tu: 1) nowe wagi istniejących kolorów jako warianty (adres karty bez zmian, cena/stan obecnej wagi bez zmian):
 *        Ice Loke NK #73 (12 g) + 7 g BZ-4492NK; Deep Luster PMY #25 (11 g) + 4 g BL-DL04PMY, 7 g BL-DL07PMY;
 *     2) nowe produkty: pudełko z uszczelką DEZ-043-O (opublikowane), waga elektroniczna SVA-HP40 (SZKIC – sprzęt elektryczny, decyzja właściciela);
 *     3) opisy Allegro (_pb_allegro_tytul / _pb_allegro_opis) dla wszystkich czterech kart.
 * Koszt zakupu (COGS) = EUR × 4,5 × 1,23. Zdjęcia nowych produktów: katalog /z (poza repo, ze strony Straideris). Idempotentne.
 */
defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
function pbd_log( $m ) { WP_CLI::log( '  ' . $m ); }
$KOSZT = function ( $eur ) { return round( $eur * 4.5 * 1.23, 2 ); };

// ---------- 1. Nowe wagi jako warianty ----------
function pbd_na_warianty( $id, $obecna, $nowe ) {
	$p = wc_get_product( $id );
	if ( ! $p || $p->is_type( 'variable' ) ) { pbd_log( "#$id już z wariantami – pomijam zamianę" ); return; }
	list( $w0, $d0 ) = $obecna;
	$stan = $p->get_stock_quantity(); $cena = $p->get_regular_price(); $sku = $p->get_sku(); $img = $p->get_image_id(); $koszt = $p->get_cogs_value();
	$hist = get_post_meta( $id, '_pb_ceny', true ); $wys = $p->get_weight(); $korekty = get_post_meta( $id, '_pb_korekty', true );
	$p->set_sku( '' ); $p->save();
	wp_set_object_terms( $id, 'variable', 'product_type' );
	$v = new WC_Product_Variable( $id );
	$wagi = array( $w0 ); $dl = array( $d0 ); foreach ( $nowe as $n ) { $wagi[] = $n[1]; $dl[] = $n[2]; }
	$term = function ( $x, $tax ) { $t = get_term_by( 'name', $x, $tax ); if ( ! $t ) { $r = wp_insert_term( $x, $tax ); $t = get_term( $r['term_id'] ); } return (int) $t->term_id; };
	// kolejność rosnąca (przyciski wagi na karcie)
	$pary = array_map( null, $wagi, $dl ); usort( $pary, function ( $a, $b ) { return (float) str_replace( ',', '.', $a[0] ) <=> (float) str_replace( ',', '.', $b[0] ); } );
	$tw = array(); $td = array(); foreach ( $pary as list( $w, $d ) ) { $tw[] = $term( $w, 'pa_waga' ); $td[] = $term( $d, 'pa_dlugosc' ); }
	$at = array_map( function ( $a ) { return clone $a; }, $v->get_attributes() );
	$at['pa_waga']->set_options( $tw ); $at['pa_waga']->set_variation( true ); $at['pa_dlugosc']->set_options( $td ); $v->set_attributes( $at );
	$v->set_manage_stock( false ); $v->set_stock_quantity( null ); $v->save();
	wp_set_object_terms( $id, $tw, 'pa_waga' ); wp_set_object_terms( $id, $td, 'pa_dlugosc' );
	$lista = array_merge( array( array( $sku, $w0, $d0, $cena, $stan, $koszt ) ), $nowe );
	usort( $lista, function ( $a, $b ) { return (float) str_replace( ',', '.', $a[1] ) <=> (float) str_replace( ',', '.', $b[1] ); } );
	foreach ( $lista as $i => list( $s, $w, $d, $c, $st, $k ) ) {
		$x = new WC_Product_Variation(); $x->set_parent_id( $id ); $x->set_attributes( array( 'pa_waga' => sanitize_title( $w ) ) );
		$x->set_sku( $s ); $x->set_regular_price( $c ); $x->set_manage_stock( true ); $x->set_stock_quantity( $st ); $x->set_image_id( $img );
		$x->set_menu_order( $i );
		if ( $wys ) $x->set_weight( $wys );
		$x->update_meta_data( '_pb_waga', $w ); $x->update_meta_data( '_pb_dlugosc', $d );
		if ( $k ) $x->set_cogs_value( (float) $k );
		if ( $s === $sku ) { if ( is_array( $hist ) ) $x->update_meta_data( '_pb_ceny', $hist ); if ( is_array( $korekty ) ) $x->update_meta_data( '_pb_korekty', $korekty ); }
		else $x->update_meta_data( '_pb_korekty', array( array( 'd' => wp_date( 'Y-m-d H:i' ), 'n' => $st, 's1' => 0, 's2' => $st, 'p' => 'dostawa Straideris STR 20262338', 'u' => 1 ) ) );
		$xid = $x->save(); pbd_log( "wariant #$xid $s $w $c zł stan $st koszt $k" );
	}
	WC_Product_Variable::sync( $id ); wc_delete_product_transients( $id );
}
function pbd_tresc( $id, $nazwa, $opis_zamiany, $krotki, $seo_t, $seo_d ) {
	$p = wc_get_product( $id ); $o = $p->get_description(); $o2 = $o;
	foreach ( $opis_zamiany as $a => $b ) { if ( false === strpos( $o2, $a ) ) { pbd_log( "#$id UWAGA: brak fragmentu: " . mb_substr( $a, 0, 60 ) ); continue; } $o2 = str_replace( $a, $b, $o2 ); }
	$p->set_name( $nazwa ); $p->set_description( $o2 ); $p->set_short_description( $krotki ); $p->save(); // adres bez zmian (bez set_slug)
	update_post_meta( $id, 'rank_math_title', $seo_t ); update_post_meta( $id, 'rank_math_description', $seo_d ); update_post_meta( $id, '_pb_seo_wlasne', 1 );
	pbd_log( "#$id → $nazwa | " . get_permalink( $id ) );
}
$DUZE = '</p><p><strong>Jaki rozmiar balansówki wybrać?</strong><br>Lżejsze balansówki (4–7 g) sprawdzają się na płytszej wodzie do ok. 4–5 m i przy aktywnym okoniu. Cięższe (11–12 g) szybciej docierają na głębokie spady, łatwiej utrzymać nad nimi kontakt z przynętą i chętniej biorą je duże okonie.</p>';
$DUZE2 = '</p><p><strong>Jaki rozmiar balansówki wybrać?</strong><br>Lżejsze balansówki (4–7 g) sprawdzają się na płytszej wodzie do ok. 4–5 m i przy aktywnym okoniu. Cięższe (11–12 g) szybciej docierają na głębokie spady i łatwiej utrzymać nad nimi kontakt z przynętą.</p>';

// Ice Loke NK
$nk = wc_get_product_id_by_sku( 'BZ-4593NK' ); $nk = $nk ? ( wc_get_product( $nk )->get_parent_id() ?: $nk ) : 73;
if ( ! wc_get_product_id_by_sku( 'BZ-4492NK' ) ) {
	pbd_na_warianty( $nk, array( '12 g', '59,3 mm' ), array( array( 'BZ-4492NK', '7 g', '49,2 mm', '29.90', 5, $KOSZT( 1.71 ) ) ) );
	pbd_tresc( $nk, 'Balansówka podlodowa Iron Wolf Ice Loke srebrno-pomarańczowa – na okonia', array(
		'<h2>Balansówka podlodowa Iron Wolf Ice Loke 12 g / 59,3 mm srebrno-pomarańczowa – na okonia</h2>' => '<h2>Balansówka podlodowa Iron Wolf Ice Loke srebrno-pomarańczowa – na okonia</h2>',
		'Wersja <strong>12 g / 59,3 mm</strong>, kolor' => 'Do wyboru: <strong>7 g / 49,2 mm</strong> lub <strong>12 g / 59,3 mm</strong>, kolor',
		'W wersji 12 g balansówka szybko schodzi na głębsze stoki, gdzie światła jest mniej. Srebro odbija wtedy to, co jeszcze przechodzi przez lód, a pomarańczowy spód jest dobrze widoczny z dołu.'
			=> 'Wersja 12 g szybko schodzi na głębsze stoki, gdzie światła jest mniej – srebro odbija wtedy to, co jeszcze przechodzi przez lód, a pomarańczowy spód jest dobrze widoczny z dołu. Lżejsza 7 g pracuje szerzej na płytszej wodzie i przy pierwszym lodzie, gdy okonie żerują bliżej brzegu.',
		'na większą głębokość i większe okonie.' => 'na większą głębokość.',
		'<td>12 g</td>' => '<td>7 g / 12 g</td>',
		'<td>59,3 mm</td>' => '<td>49,2 mm / 59,3 mm</td>',
		'<strong>Na jaką głębokość wybrać srebrno-pomarańczową Ice Loke 12 g?</strong><br>Najlepiej na głębsze stoki i blaty, gdzie lżejsza balansówka schodzi zbyt wolno.'
			=> '<strong>7 czy 12 g – którą srebrno-pomarańczową Ice Loke wybrać?</strong><br>7 g na płytszą wodę do ok. 4–5 m i spokojniejsze prowadzenie, 12 g na głębsze stoki i blaty, gdzie lżejsza balansówka schodzi zbyt wolno.',
		$DUZE => $DUZE2,
	), 'Balansówka podlodowa Iron Wolf Ice Loke 7 g / 49,2 mm lub 12 g / 59,3 mm, kolor srebrno-pomarańczowy (NK). Brokatowy grzbiet, plastikowa płetwa ogonowa.',
	'Balansówka Iron Wolf Ice Loke srebrno-pomarańczowa 7–12 g',
	'Balansówka Iron Wolf Ice Loke srebrno-pomarańczowa, 7 lub 12 g: lustrzane srebro, granatowy grzbiet i pomarańczowy brzuch – dobrze widoczna z dołu. Na okonia.' );
}

// Deep Luster PMY
$pm = wc_get_product_id_by_sku( 'BL-DL11PMY' ); $pm = $pm ? ( wc_get_product( $pm )->get_parent_id() ?: $pm ) : 25;
if ( ! wc_get_product_id_by_sku( 'BL-DL04PMY' ) ) {
	pbd_na_warianty( $pm, array( '11 g', '50 mm' ), array(
		array( 'BL-DL04PMY', '4 g', '33 mm', '19.90', 10, $KOSZT( 1.48 ) ),
		array( 'BL-DL07PMY', '7 g', '42 mm', '24.90', 5, $KOSZT( 1.71 ) ), // 24,90 = cena 11 g na tej karcie (inne kolory 7 g: 29,90) – do decyzji właściciela
	) );
	pbd_tresc( $pm, 'Balansówka podlodowa Iron Wolf Deep Luster zielono-żółta w cętki – na okonia', array(
		'<h2>Balansówka podlodowa Iron Wolf Deep Luster 11 g / 50 mm zielono-żółta w cętki – na okonia</h2>' => '<h2>Balansówka podlodowa Iron Wolf Deep Luster zielono-żółta w cętki – na okonia</h2>',
		'Wersja <strong>11 g / 50 mm</strong> w kolorze <strong>PMY</strong>. Dzięki zwartej, ciężkiej sylwetce szybko schodzi na zadaną głębokość i pracuje stabilnie nawet na głębszej wodzie.'
			=> 'Dostępne wersje: <strong>4 g / 33 mm, 7 g / 42 mm i 11 g / 50 mm</strong> w kolorze <strong>PMY</strong>. Dzięki zwartej, ciężkiej sylwetce szybko schodzi na zadaną głębokość i pracuje stabilnie także na głębszej wodzie.',
		'Dobrze sprawdza się też w ciemnej, torfowej wodzie i pod grubym śniegiem.' => 'Dobrze sprawdza się też w ciemnej, torfowej wodzie i pod grubym śniegiem – lekkie 4 i 7 g także na płytkich, mętnych zatokach.',
		'większe – na głębokich spadach i przy polowaniu na duże okonie.' => 'większe – na głębokich spadach.',
		'<td>11 g</td>' => '<td>4 g / 7 g / 11 g</td>',
		'<td>50 mm</td>' => '<td>33 mm / 42 mm / 50 mm</td>',
		'<strong>Czy zielono-żółta Deep Luster 11 g nadaje się na głęboką wodę?</strong><br>Tak. Na głębokości kolory blakną szybciej, a jaskrawa żółć z luminoforem pozostaje widoczna dłużej. Waga 11 g pozwala szybko zejść na głębokie stoki.'
			=> '<strong>Którą wagę zielono-żółtej Deep Luster wybrać?</strong><br>4 g na płytką wodę i ostrożne okonie, 7 g jako uniwersalną na średnią głębokość, 11 g na głębokie stoki. Na głębokości kolory blakną szybciej, a jaskrawa żółć z luminoforem pozostaje widoczna dłużej.',
		$DUZE => $DUZE2,
	), 'Balansówka podlodowa Iron Wolf Deep Luster 4 g / 33 mm, 7 g / 42 mm lub 11 g / 50 mm, kolor zielono-żółty w cętki (PMY). Kryształowy ogonek i oczka, wykończenie UV + luminofor + brokat.',
	'Balansówka Iron Wolf Deep Luster zielono-żółta 4–11 g',
	'Balansówka Iron Wolf Deep Luster zielono-żółta w cętki, 4, 7 lub 11 g – najjaskrawsza Deep Luster z luminoforem na ciemną wodę i zaśnieżony lód. Na okonia.' );
}

// ---------- 2. Nowe produkty ----------
function pbd_zdjecie( $plik, $alt, $post ) {
	$src = "/z/$plik.jpg"; if ( ! file_exists( $src ) ) { pbd_log( "brak pliku $src" ); return 0; }
	$tmp = wp_tempnam( $plik ); copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => "$plik.jpg", 'tmp_name' => $tmp ), $post, $alt );
	if ( is_wp_error( $id ) ) { pbd_log( 'zdjęcie: ' . $id->get_error_message() ); return 0; }
	update_post_meta( $id, '_wp_attachment_image_alt', $alt ); return $id;
}
function pbd_nowy( $d ) {
	if ( wc_get_product_id_by_sku( $d['sku'] ) ) { pbd_log( $d['sku'] . ' już jest – pomijam' ); return wc_get_product_id_by_sku( $d['sku'] ); }
	$p = new WC_Product_Simple();
	$p->set_name( $d['nazwa'] ); $p->set_status( $d['status'] ); $p->set_sku( $d['sku'] ); $p->set_regular_price( $d['cena'] );
	$p->set_manage_stock( true ); $p->set_stock_quantity( $d['stan'] ); $p->set_weight( $d['waga'] );
	$p->set_description( $d['opis'] ); $p->set_short_description( $d['krotki'] );
	$p->set_category_ids( array_map( function ( $s ) { return get_term_by( 'slug', $s, 'product_cat' )->term_id; }, $d['kat'] ) );
	$p->set_cogs_value( $d['koszt'] );
	if ( ! empty( $d['marka'] ) ) {
		$t = get_term_by( 'name', $d['marka'], 'pa_marka' );
		$a = new WC_Product_Attribute(); $a->set_id( wc_attribute_taxonomy_id_by_name( 'pa_marka' ) ); $a->set_name( 'pa_marka' ); $a->set_options( array( (int) $t->term_id ) ); $a->set_visible( true );
		$p->set_attributes( array( 'pa_marka' => $a ) );
	}
	$id = $p->save();
	if ( ! empty( $d['marka'] ) ) { wp_set_object_terms( $id, (int) get_term_by( 'name', $d['marka'], 'pa_marka' )->term_id, 'pa_marka' ); wp_set_object_terms( $id, sanitize_title( $d['marka'] ), 'product_brand' ); }
	$img = pbd_zdjecie( $d['zdj'][0], $d['zdj'][1], $id ); if ( $img ) { $p = wc_get_product( $id ); $p->set_image_id( $img ); $p->save(); }
	update_post_meta( $id, 'rank_math_title', $d['seo_t'] ); update_post_meta( $id, 'rank_math_description', $d['seo_d'] );
	update_post_meta( $id, 'rank_math_focus_keyword', $d['fraza'] ); update_post_meta( $id, '_pb_seo_wlasne', 1 );
	foreach ( $d['meta'] ?? array() as $k => $v ) update_post_meta( $id, $k, $v );
	update_post_meta( $id, '_pb_korekty', array( array( 'd' => wp_date( 'Y-m-d H:i' ), 'n' => $d['stan'], 's1' => 0, 's2' => $d['stan'], 'p' => 'dostawa Straideris STR 20262338', 'u' => 1 ) ) );
	pbd_log( "NOWY #$id " . $d['sku'] . ' [' . $d['status'] . '] ' . $d['nazwa'] . ' | ' . get_permalink( $id ) );
	return $id;
}
$dez = pbd_nowy( array(
	'sku' => 'DEZ-043-O', 'status' => 'publish', 'cena' => '34.90', 'stan' => 3, 'waga' => '0.3', 'koszt' => $KOSZT( 2.73 ), 'kat' => array( 'pudelka-wedkarskie' ), 'marka' => 'Iron Wolf',
	'nazwa' => 'Pudełko wędkarskie z uszczelką 27,5 x 18,5 x 5 cm – szczelne, na balansówki i blaszki',
	'zdj' => array( 'pudelko-wedkarskie-z-uszczelka-iron-wolf-27-5-x-18-5-x-5-cm', 'Pudełko wędkarskie Iron Wolf z uszczelką 27,5 x 18,5 x 5 cm – szczelne, z przegródkami' ),
	'fraza' => 'pudełko wędkarskie',
	'seo_t' => 'Pudełko wędkarskie z uszczelką Iron Wolf 27,5 x 18,5 x 5 cm',
	'seo_d' => 'Szczelne pudełko wędkarskie Iron Wolf 27,5 x 18,5 x 5 cm z uszczelką i zatrzaskami – przynęty zostają suche także na lodzie. Przegródki na balansówki i blaszki.',
	'krotki' => 'Szczelne pudełko wędkarskie Iron Wolf 27,5 x 18,5 x 5 cm z uszczelką w pokrywie i zatrzaskami – przynęty i kotwiczki zostają suche.',
	'opis' => '<h2>Pudełko wędkarskie z uszczelką 27,5 x 18,5 x 5 cm – szczelne, na balansówki i blaszki</h2>'
		. '<p>Na lodzie wszystko szybko robi się mokre: śnieg na rękawicach, woda z przerębla, topniejący lód w torbie. <strong>Szczelne pudełko Iron Wolf</strong> ma <strong>pomarańczową uszczelkę na całym obwodzie pokrywy</strong> i zatrzaski, które dociskają ją do korpusu. Dzięki temu balansówki, blaszki i cykady zostają suche, a kotwiczki nie rdzewieją między wyjazdami.</p>'
		. '<p>Przezroczysta, przyciemniana pokrywa pozwala zobaczyć zawartość bez otwierania, a wysokość 5 cm pozwala zmieścić w przegródkach także balansówki z podwieszoną kotwiczką i płetwą ogonową. Płaski kształt pasuje do bocznej kieszeni torby, skrzynki podlodowej albo plecaka.</p>'
		. '<ul><li>Uszczelka na obwodzie pokrywy – ochrona przed wodą i wilgocią</li><li>Zatrzaski dociskające pokrywę</li><li>Przegródki – przynęty nie plączą się kotwiczkami</li><li>Przezroczysta pokrywa – szybko znajdziesz potrzebną przynętę</li><li>Rozmiar 27,5 x 18,5 x 5 cm</li></ul>'
		. '<h3>Specyfikacja</h3><table><tr><td><strong>Marka</strong></td><td>Iron Wolf</td></tr><tr><td><strong>Typ</strong></td><td>jednostronne, szczelne, z uszczelką i przegródkami</td></tr><tr><td><strong>Wymiary</strong></td><td>27,5 x 18,5 x 5,0 cm</td></tr><tr><td><strong>Kolor</strong></td><td>przezroczysty szary, pomarańczowa uszczelka i zatrzaski</td></tr><tr><td><strong>Opakowanie</strong></td><td>1 szt. (bez przynęt)</td></tr></table>'
		. '<h3>Najczęstsze pytania</h3><p><strong>Czym różni się od zwykłego pudełka na przynęty?</strong><br>Uszczelką w pokrywie. Zwykłe pudełko przepuszcza wodę i wilgoć, przez co kotwiczki rdzewieją, a przynęty trzeba suszyć po każdym wyjeździe. Tu pokrywa dociśnięta zatrzaskami zamyka zawartość szczelnie.</p>'
		. '<p><strong>Czy zmieszczą się balansówki?</strong><br>Tak, pudełko ma 5 cm wysokości – w przegródkach zmieścisz balansówki z kotwiczką i płetwą, blaszki, cykady VIB, a także mormyszki i drobne akcesoria. Mokre przynęty po łowieniu warto odłożyć do jednej przegródki i po powrocie zostawić pudełko otwarte do wyschnięcia.</p>'
		. '<p><strong>Czy przynęty są w zestawie?</strong><br>Nie – przedmiotem sprzedaży jest samo pudełko. Przynęty na zdjęciu pokazują tylko, jak można je rozłożyć.</p>',
	'meta' => array(
		'_pb_allegro_tytul' => 'Pudełko wędkarskie szczelne z uszczelką Iron Wolf 27,5x18,5x5 cm',
		'_pb_allegro_opis' => '<h2>Szczelne pudełko na przynęty Iron Wolf 27,5 x 18,5 x 5 cm</h2>'
			. '<p>Pudełko z uszczelką na całym obwodzie pokrywy i zatrzaskami. Chroni przynęty przed wodą z przerębla, śniegiem i wilgocią – kotwiczki nie rdzewieją, a przynęty nie trzeba suszyć po każdym wyjeździe.</p>'
			. '<ul><li>Uszczelka w pokrywie, zatrzaski dociskające</li><li>Przegródki – przynęty się nie plączą</li><li>Przezroczysta pokrywa – widać zawartość</li><li>Wysokość 5 cm – zmieszczą się balansówki z kotwiczką</li></ul>'
			. '<h2>Parametry</h2><table><tr><th>Parametr</th><th>Wartość</th></tr><tr><td>Marka</td><td>Iron Wolf</td></tr><tr><td>Wymiary</td><td>27,5 x 18,5 x 5,0 cm</td></tr><tr><td>Typ</td><td>jednostronne, z uszczelką</td></tr><tr><td>Kolor</td><td>szary przezroczysty / pomarańczowy</td></tr><tr><td>W zestawie</td><td>1 pudełko (bez przynęt)</td></tr></table>',
	),
) );
$sva = pbd_nowy( array(
	'sku' => 'SVA-HP40', 'status' => 'draft', 'cena' => '34.90', 'stan' => 3, 'waga' => '0.1', 'koszt' => $KOSZT( 2.92 ), 'kat' => array( 'akcesoria-wedkarskie' ),
	'nazwa' => 'Waga elektroniczna wędkarska do 40 kg z hakiem – wyświetlacz LCD, tara',
	'zdj' => array( 'waga-elektroniczna-wedkarska-40-kg-z-hakiem', 'Ręczna waga elektroniczna wędkarska do 40 kg z hakiem i wyświetlaczem LCD' ),
	'fraza' => 'waga wędkarska elektroniczna',
	'seo_t' => 'Waga elektroniczna wędkarska do 40 kg z hakiem',
	'seo_d' => 'Ręczna waga elektroniczna do 40 kg z hakiem i wyświetlaczem LCD – do ważenia skrzynki, plecaka, bagażu i złowionych ryb. Tara, kilka jednostek, mały rozmiar.',
	'krotki' => 'Ręczna waga elektroniczna do 40 kg z hakiem i podświetlanym wyświetlaczem LCD. Funkcja tary, przełączanie jednostek.',
	'opis' => '<h2>Waga elektroniczna wędkarska do 40 kg z hakiem – wyświetlacz LCD, tara</h2>'
		. '<p>Mała <strong>ręczna waga elektroniczna</strong> mieści się w kieszeni kurtki albo w torbie z akcesoriami. Zawieś ładunek na stalowym haku, podnieś wagę za pasek i odczytaj wynik na <strong>wyświetlaczu LCD</strong>. Udźwig: <strong>do 40 kg</strong>.</p>'
		. '<p>Przydaje się nie tylko nad wodą: zważysz złowione ryby (np. w siatce lub worku – przyciskiem TARE odejmiesz ich wagę), skrzynkę podlodową, plecak, a przed wyjazdem także bagaż do samolotu.</p>'
		. '<ul><li>Udźwig do 40 kg</li><li>Wyświetlacz LCD</li><li>Przyciski: POWER (włącz/wyłącz), UNIT (zmiana jednostki), TARE (tara)</li><li>Stalowy hak i pasek na dłoń</li><li>Kompaktowa obudowa</li></ul>'
		. '<h3>Specyfikacja</h3><table><tr><td><strong>Typ</strong></td><td>waga hakowa elektroniczna (ręczna)</td></tr><tr><td><strong>Udźwig</strong></td><td>do 40 kg</td></tr><tr><td><strong>Wyświetlacz</strong></td><td>LCD</td></tr><tr><td><strong>Funkcje</strong></td><td>tara, zmiana jednostki</td></tr><tr><td><strong>Zasilanie</strong></td><td>baterie (nie są dołączone)</td></tr><tr><td><strong>Opakowanie</strong></td><td>1 szt.</td></tr></table>'
		. '<h3>Najczęstsze pytania</h3><p><strong>Jak zważyć rybę w siatce lub worku?</strong><br>Zawieś pustą siatkę na haku i naciśnij TARE – waga się wyzeruje. Potem włóż rybę i odczytaj wynik.</p>'
		. '<p><strong>Czy baterie są w zestawie?</strong><br>Nie, baterie trzeba dokupić osobno.</p>',
	'meta' => array(
		'_pb_gpsr_producent' => 'Dystrybutor w UE: STRAIDERIS UAB, Gėlių g. 2, LT-14184 Avižieniai, rej. wileński, Litwa, e-mail: info@straideris.lt',
		'_pb_gpsr_ostrzezenie' => 'Urządzenie elektroniczne zasilane bateriami – baterie przechowuj poza zasięgiem dzieci. Nie przekraczaj udźwigu 40 kg. Zużytego urządzenia i baterii nie wyrzucaj z odpadami komunalnymi – oddaj je do punktu zbiórki.',
		'_pb_allegro_tytul' => 'Waga elektroniczna wędkarska hakowa do 40 kg LCD tara',
		'_pb_allegro_opis' => '<h2>Ręczna waga elektroniczna do 40 kg</h2>'
			. '<p>Kieszonkowa waga hakowa z wyświetlaczem LCD. Zważysz złowione ryby, skrzynkę wędkarską, plecak albo bagaż przed lotem.</p>'
			. '<ul><li>Udźwig do 40 kg</li><li>Funkcja tary – zważysz rybę w siatce lub worku</li><li>Przycisk zmiany jednostki</li><li>Stalowy hak i pasek na dłoń</li></ul>'
			. '<h2>Parametry</h2><table><tr><th>Parametr</th><th>Wartość</th></tr><tr><td>Typ</td><td>waga hakowa elektroniczna</td></tr><tr><td>Udźwig</td><td>40 kg</td></tr><tr><td>Wyświetlacz</td><td>LCD</td></tr><tr><td>Zasilanie</td><td>baterie (brak w zestawie)</td></tr><tr><td>W zestawie</td><td>1 waga</td></tr></table>',
	),
) );

// ---------- 3. Opisy Allegro dla kart z nowymi wagami ----------
update_post_meta( $nk, '_pb_allegro_tytul', 'Balansówka Iron Wolf Ice Loke srebrno-pomarańczowa na okonia' );
update_post_meta( $nk, '_pb_allegro_opis', '<h2>Iron Wolf Ice Loke srebrno-pomarańczowa – balansówka na okonia</h2>'
	. '<p>Litewska balansówka podlodowa z ciężkim korpusem ze stopu metalu. Lustrzane srebrne boki w łuskę, granatowy grzbiet z brokatem i pomarańczowy brzuch – kontrast dobrze widoczny dla okonia patrzącego z dołu.</p>'
	. '<ul><li>7 g / 49,2 mm – płytsza woda, pierwszy lód</li><li>12 g / 59,3 mm – głębsze stoki i blaty</li><li>Plastikowa płetwa ogonowa – praca po łuku i powrót pod przerębel</li><li>Haki z przodu i z tyłu, kotwiczka pod korpusem</li><li>Powłoka UV</li></ul>'
	. '<h2>Parametry</h2><table><tr><th>Parametr</th><th>Wartość</th></tr><tr><td>Marka</td><td>Iron Wolf</td></tr><tr><td>Model</td><td>Ice Loke</td></tr><tr><td>Kolor</td><td>srebrno-pomarańczowy (NK)</td></tr><tr><td>Waga / długość</td><td>7 g / 49,2 mm lub 12 g / 59,3 mm</td></tr><tr><td>Korpus</td><td>stop metalu</td></tr><tr><td>W zestawie</td><td>1 szt.</td></tr></table>' );
update_post_meta( $pm, '_pb_allegro_tytul', 'Balansówka Iron Wolf Deep Luster zielono-żółta w cętki na okonia' );
update_post_meta( $pm, '_pb_allegro_opis', '<h2>Iron Wolf Deep Luster zielono-żółta w cętki – balansówka na okonia</h2>'
	. '<p>Najjaskrawszy kolor serii Deep Luster: żółty korpus z zielonymi plamami, pomarańczowa głowa i gęsty czarny brokat. Wykończenie UV + luminofor (świeci po naświetleniu) + brokat – na mętną wodę, gruby śnieg na lodzie i pochmurne dni.</p>'
	. '<ul><li>4 g / 33 mm – płytka woda, ostrożne okonie</li><li>7 g / 42 mm – uniwersalna</li><li>11 g / 50 mm – głębokie stoki</li><li>Kryształowe oczka i kryształ na ogonku</li><li>Jednolite haki z przodu i z tyłu</li></ul>'
	. '<h2>Parametry</h2><table><tr><th>Parametr</th><th>Wartość</th></tr><tr><td>Marka</td><td>Iron Wolf</td></tr><tr><td>Model</td><td>Deep Luster</td></tr><tr><td>Kolor</td><td>zielono-żółty w cętki (PMY)</td></tr><tr><td>Waga / długość</td><td>4 g / 33 mm, 7 g / 42 mm lub 11 g / 50 mm</td></tr><tr><td>Wykończenie</td><td>UV + luminofor + brokat</td></tr><tr><td>W zestawie</td><td>1 szt.</td></tr></table>' );
WP_CLI::success( "Gotowe: NK #$nk, PMY #$pm, DEZ #$dez, SVA #$sva" );
