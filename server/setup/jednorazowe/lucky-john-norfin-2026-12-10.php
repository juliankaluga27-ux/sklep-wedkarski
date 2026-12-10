<?php
/**
 * Jednorazowo (2026-12-10): szkice produktów Lucky John / Norfin z proformy LJE260923 (Lucky John Europe, wysyłka 11.12, dostawa ~16.12).
 * Przedsprzedaż 6 dni, stan = ilość z proformy. Ceny = decyzja właściciela (RRP zaokrąglone w górę; balansówki 29,90).
 * Idempotentne po SKU (istniejący SKU pomijany). Ceny NIGDY nie są nadpisywane.
 *
 * Zdjęcia: salmo.lv (katalog dystrybutora) → JPG max 1600 px na białym tle, polskie nazwy plików i alty.
 *   Główne zdjęcie zawsze czyste (bez doklejonego logo/ikon – wymóg Google Merchant), zdjęcia z logo/linijką dalej w galerii.
 * Opisy: lucky-john-norfin-opisy-2026-12-10.json (Sonnet, research + wytyczne sklepu); specyfikacja i FAQ składane tutaj.
 * Wagi tego samego koloru łączy w warianty setup/warianty.php (apply.sh) – dopiero po publikacji.
 * Logo marek: pliki w wp-content/uploads/pbfish-hurt/logo-*.png (NIE w repo – znak towarowy).
 *
 * Uruchomienie: docker compose run --rm -T cli wp eval-file /setup/jednorazowe/lucky-john-norfin-2026-12-10.php
 */
defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function pbl( $m ) { WP_CLI::log( '  ' . $m ); }
function pbl_term( $tax, $name ) {
	$t = get_term_by( 'name', $name, $tax );
	if ( $t ) return (int) $t->term_id;
	$r = wp_insert_term( $name, $tax );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
}
function pbl_cat( $slug ) { $t = get_term_by( 'slug', $slug, 'product_cat' ); return $t ? (int) $t->term_id : 0; }
function pbl_slug( $t ) { return trim( preg_replace( '/-+/', '-', sanitize_title( remove_accents( str_replace( array( '/', '–', ',', '(', ')' ), ' ', $t ) ) ) ), '-' ); }
function pbl_tabela( array $w ) {
	$h = '<h3>Specyfikacja</h3><table><tbody>';
	foreach ( $w as $k => $v ) if ( $v !== '' && $v !== null ) $h .= '<tr><td><strong>' . $k . '</strong></td><td>' . $v . '</td></tr>';
	return $h . '</tbody></table>';
}

$O = json_decode( (string) file_get_contents( __DIR__ . '/lucky-john-norfin-opisy-2026-12-10.json' ), true );
if ( ! $O ) WP_CLI::error( 'Brak pliku z opisami (lucky-john-norfin-opisy-2026-12-10.json).' );

function pbl_opis( $O, $model, $h2, $wersja, array $tabela ) {
	$o = $O[ $model ];
	$h = '<h2>' . esc_html( $h2 ) . '</h2>' . $o['wstep'];
	if ( $wersja ) $h .= '<p>Wersja <strong>' . $wersja . '</strong>.</p>'; // warianty.php zamienia na „Do wyboru: …”
	$h .= '<ul>' . implode( '', array_map( function ( $z ) { return '<li>' . esc_html( $z ) . '</li>'; }, $o['zalety'] ) ) . '</ul>';
	if ( ! empty( $o['prowadzenie'] ) ) $h .= '<h3>' . ( $model === 'aurora' ? 'Zastosowanie' : 'Jak łowić' ) . '</h3>' . $o['prowadzenie'];
	$h .= pbl_tabela( $tabela );
	if ( ! empty( $o['faq'] ) ) {
		$h .= '<h3>Najczęstsze pytania</h3>';
		foreach ( $o['faq'] as $qa ) $h .= '<p><strong>' . esc_html( $qa[0] ) . '</strong><br>' . esc_html( $qa[1] ) . '</p>';
	}
	return $h;
}

// ---------- kategoria Akcesoria → Rękawice wędkarskie ----------
if ( ! pbl_cat( 'rekawice-wedkarskie' ) ) {
	wp_insert_term( 'Rękawice wędkarskie', 'product_cat', array( 'slug' => 'rekawice-wedkarskie', 'parent' => pbl_cat( 'akcesoria-wedkarskie' ) ) );
	update_term_meta( pbl_cat( 'rekawice-wedkarskie' ), 'order', 9 );
	pbl( 'kategoria Rękawice wędkarskie' );
}
if ( ! empty( $O['kategoria_rekawice'] ) ) {
	$k = $O['kategoria_rekawice']; $tid = pbl_cat( 'rekawice-wedkarskie' );
	wp_update_term( $tid, 'product_cat', array( 'description' => $k['opis_html'] ) );
	update_term_meta( $tid, 'rank_math_title', $k['seo_title'] );
	update_term_meta( $tid, 'rank_math_description', $k['seo_desc'] );
}

// ---------- logo marek ----------
foreach ( array( 'lucky-john' => 'Lucky John', 'norfin' => 'Norfin' ) as $slug => $nazwa ) {
	$t = get_term_by( 'slug', $slug, 'product_brand' );
	if ( ! $t ) { $r = wp_insert_term( $nazwa, 'product_brand', array( 'slug' => $slug ) ); $t = get_term( $r['term_id'], 'product_brand' ); }
	$plik = WP_CONTENT_DIR . '/uploads/pbfish-hurt/logo-' . $slug . '.png';
	if ( get_term_meta( $t->term_id, 'thumbnail_id', true ) || ! file_exists( $plik ) ) continue;
	$tmp = wp_tempnam( 'logo' ); copy( $plik, $tmp );
	$id = media_handle_sideload( array( 'name' => 'logo-' . $slug . '.png', 'tmp_name' => $tmp ), 0, 'Logo ' . $nazwa );
	if ( is_wp_error( $id ) ) { pbl( 'logo ' . $nazwa . ': ' . $id->get_error_message() ); continue; }
	update_post_meta( $id, '_wp_attachment_image_alt', 'Logo ' . $nazwa );
	update_term_meta( $t->term_id, 'thumbnail_id', $id );
	pbl( 'logo ' . $nazwa . ' #' . $id );
}

// ---------- zdjęcia ----------
// Typy: P = czysty produkt, R = z linijką i logo, I = z logo i ikonami, K = opakowanie, F = zdjęcie z okoniem. Kolejność w sklepie: P → R → I → K → F.
function pbl_zdjecia( $sku, $nazwa, array $zd, array $alty_wlasne = array() ) {
	$kol = array( 'P' => 0, 'R' => 1, 'I' => 2, 'K' => 3, 'F' => 4 );
	uasort( $zd, function ( $a, $b ) use ( $kol ) { return $kol[ $a[0] ] <=> $kol[ $b[0] ]; } );
	$baza = pbl_slug( preg_split( '/\s+–\s+/u', $nazwa )[0] );
	$nazwa_k = preg_split( '/\s+–\s+/u', $nazwa )[0];
	$ROLA = array( 'P' => array( '', 'z boku', 'szczegóły' ), 'R' => array( 'wymiary' ), 'I' => array( 'parametry' ), 'K' => array( 'w opakowaniu', 'opakowanie' ), 'F' => array( 'okoń złowiony na tę przynętę', 'okonie spod lodu' ) );
	$licz = array(); $ids = array(); $i = 0;
	foreach ( $zd as $n => $z ) {
		[ $typ, $url ] = $z;
		$r = wp_remote_get( $url, array( 'timeout' => 60 ) );
		if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 200 ) { pbl( "  zdjęcie $sku/$n: błąd pobierania" ); continue; }
		$src = @imagecreatefromstring( wp_remote_retrieve_body( $r ) );
		if ( ! $src ) continue;
		$w = imagesx( $src ); $h = imagesy( $src ); $f = min( 1, 1600 / max( $w, $h ) );
		$nw = (int) round( $w * $f ); $nh = (int) round( $h * $f );
		$im = imagecreatetruecolor( $nw, $nh ); imagefill( $im, 0, 0, imagecolorallocate( $im, 255, 255, 255 ) );
		imagecopyresampled( $im, $src, 0, 0, 0, 0, $nw, $nh, $w, $h );
		$li = $licz[ $typ ] = ( $licz[ $typ ] ?? -1 ) + 1;
		$rola = $alty_wlasne[ $n ] ?? ( $ROLA[ $typ ][ min( $li, count( $ROLA[ $typ ] ) - 1 ) ] . ( $li >= count( $ROLA[ $typ ] ) ? ' ' . ( $li + 1 ) : '' ) );
		$alt  = $i === 0 ? $nazwa_k : $nazwa_k . ' – ' . $rola;
		$plik = ( $i === 0 ? $baza : $baza . '-' . pbl_slug( $rola ) ) . '.jpg';
		$tmp  = wp_tempnam( $plik );
		imagejpeg( $im, $tmp, 86 );
		$id = media_handle_sideload( array( 'name' => $plik, 'tmp_name' => $tmp ), 0, $alt );
		if ( is_wp_error( $id ) ) { pbl( "  zdjęcie $sku/$n: " . $id->get_error_message() ); continue; }
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		$ids[] = $id; $i++;
	}
	return $ids;
}

// ---------- dane produktów ----------
$KOLOR = array( // nazwa (forma żeńska) / atrybut Kolor (męska, z kodem) – odczytane ze zdjęć
	'12HRT' => array( 'srebrna w czarne pręgi', 'srebrny w czarne pręgi (12HRT)' ),
	'15H'   => array( 'niebiesko-srebrna holo', 'niebiesko-srebrny holo (15H)' ),
	'15HRT' => array( 'niebiesko-srebrna z czerwonym ogonem', 'niebiesko-srebrny, czerwony ogon (15HRT)' ),
	'67H'   => array( 'niebieska z pomarańczowym brzuchem', 'niebieski z pomarańczowym brzuchem (67H)' ),
	'103'   => array( 'oliwkowa w niebieskie pręgi', 'oliwkowy w niebieskie pręgi (103)' ),
	'114'   => array( 'fioletowa w czerwone pręgi', 'fioletowy w czerwone pręgi (114)' ),
	'11HRT' => array( 'złota w czarne pręgi', 'złoty w czarne pręgi (11HRT)' ),
	'13H'   => array( 'czarno-srebrna', 'czarno-srebrny (13H)' ),
	'29'    => array( 'zielono-żółta', 'zielono-żółty (29)' ),
	'301RT' => array( 'zielono-pomarańczowa w pręgi', 'zielono-pomarańczowy w pręgi (301RT)' ),
	'62'    => array( 'czerwona w żółte pręgi', 'czerwony w żółte pręgi (62)' ),
	'36RT'  => array( 'żółto-zielona w czarne pręgi', 'żółto-zielony w czarne pręgi (36RT)' ),
	'45H'   => array( 'niebieska w plamki', 'niebieski w plamki (45H)' ),
	'31RT'  => array( 'żółta z czarnym grzbietem', 'żółty z czarnym grzbietem (31RT)' ),
	'G'     => array( 'złota', 'złoty (G)' ),
	'S'     => array( 'srebrna', 'srebrny (S)' ),
	'BI'    => array( 'niebiesko-różowa holo', 'niebiesko-różowy holo (BI)' ),
);
// [ SKU, model-klucz opisu, model (atrybut), waga, długość, hak, kod koloru, stan, typy zdjęć, katalog salmo ]
$PRZYNETY = array(
	array( '51351-12HRT', 'nordic', 'Nordic', '8,7 g', '35 mm', '', '12HRT', 3, 'PPK', 72 ),
	array( '51351-15H',   'nordic', 'Nordic', '8,7 g', '35 mm', '', '15H',   3, 'PPK', 72 ),
	array( '51351-67H',   'nordic', 'Nordic', '8,7 g', '35 mm', '', '67H',   3, 'PPK', 72 ),
	array( '51401-103',   'nordic', 'Nordic', '12 g', '50 mm', '12', '103',  3, 'IRPPK', 73 ),
	array( '51401-114',   'nordic', 'Nordic', '12 g', '50 mm', '12', '114',  3, 'IRPPK', 73 ),
	array( '51401-11HRT', 'nordic', 'Nordic', '12 g', '50 mm', '12', '11HRT', 3, 'IRPPK', 73 ),
	array( '51401-12HRT', 'nordic', 'Nordic', '12 g', '50 mm', '12', '12HRT', 3, 'IRPPK', 73 ),
	array( '51401-13H',   'nordic', 'Nordic', '12 g', '50 mm', '12', '13H',  3, 'IRPPKF', 73 ),
	array( '51401-15HRT', 'nordic', 'Nordic', '12 g', '50 mm', '12', '15HRT', 10, 'PPPPPK', 73 ),
	array( '51401-29',    'nordic', 'Nordic', '12 g', '50 mm', '12', '29',   3, 'IRPPKFF', 73 ),
	array( '51401-301RT', 'nordic', 'Nordic', '12 g', '50 mm', '12', '301RT', 3, 'IRPPK', 73 ),
	array( '51401-62',    'nordic', 'Nordic', '12 g', '50 mm', '12', '62',   3, 'PPK', 73 ),
	array( '51401-67H',   'nordic', 'Nordic', '12 g', '50 mm', '12', '67H',  5, 'PPK', 73 ),
	array( '51501-15HRT', 'nordic', 'Nordic', '21 g', '65 mm', '10', '15HRT', 3, 'IRKK', 73 ),
	array( '61401-301RT', 'baltic', 'Baltic', '10 g', '40 mm', '12', '301RT', 3, 'IRPPKK', 73 ),
	array( '71413-36RT',  'fin', 'Fin', '11 g', '60 mm', '12', '36RT', 3, 'IRPPKK', 73 ),
	array( '71413-45H',   'fin', 'Fin', '11 g', '60 mm', '12', '45H',  3, 'IRPPKK', 73 ),
	array( '81301-31RT',  'classic', 'Classic', '5 g', '30 mm', '14', '31RT', 3, 'PPK', 73 ),
	array( '81401-29',    'classic', 'Classic', '6 g', '40 mm', '12', '29',   3, 'PPF', 73 ),
	array( '81401-36RT',  'classic', 'Classic', '6 g', '40 mm', '12', '36RT', 3, 'PPK', 73 ),
	array( '81601-15H',   'classic', 'Classic', '16 g', '60 mm', '10', '15H', 3, 'IRPPKK', 73 ),
	array( '81601-31RT',  'classic', 'Classic', '16 g', '60 mm', '10', '31RT', 3, 'IRPPKK', 73 ),
	array( '82752-G',     's_z', 'S-Z', '4 g', '42 mm', '', 'G', 3, 'PK', 73 ),
	array( '82752-S',     's_z', 'S-Z', '4 g', '42 mm', '', 'S', 3, 'PK', 73 ),
	array( '82762-G',     's_z', 'S-Z', '7 g', '55 mm', '', 'G', 5, 'PK', 73 ),
	array( '82762-S',     's_z', 'S-Z', '7 g', '55 mm', '', 'S', 3, 'PK', 73 ),
	array( 'LJPE40-BI',   'peip', 'Peip', '5 g', '40 mm', '', 'BI', 3, 'PK', 73 ),
	array( 'LJPE50-BI',   'peip', 'Peip', '9 g', '50 mm', '', 'BI', 3, 'PK', 73 ),
);
$P = array();
foreach ( $PRZYNETY as $x ) {
	[ $sku, $mk, $model, $waga, $dl, $hak, $kod, $stan, $typy, $kat ] = $x;
	[ $kol_n, $kol_a ] = $KOLOR[ $kod ];
	$blacha = in_array( $mk, array( 's_z', 'peip' ), true );
	$nazwa  = ( $blacha ? 'Blacha podlodowa' : 'Balansówka podlodowa' ) . " Lucky John $model $waga / $dl $kol_n – "
		. ( $mk === 's_z' ? 'kotwiczka na łańcuszku' : ( $mk === 'peip' ? 'błystka pionowa z hologramem' : 'na okonia' ) );
	$P[] = array(
		'sku' => $sku, 'typ' => 'przyneta', 'mk' => $mk, 'nazwa' => $nazwa, 'cena' => $blacha && $mk === 'peip' ? '34.90' : '29.90', 'stan' => $stan,
		'kat' => array( $blacha ? 'blachy-podlodowe' : 'balansowki' ), 'marka' => 'Lucky John', 'typy' => $typy,
		'podtytul' => $blacha ? '' : 'Do połowu okoni. Bałtycka precyzja.',
		'attr' => array( 'pa_marka' => 'Lucky John', 'pa_model' => $model, 'pa_waga' => $waga, 'pa_dlugosc' => $dl, 'pa_kolor' => $kol_a, 'pa_metoda' => $blacha ? 'Na blaszki' : 'Na balansówki' ),
		'waga_kg' => '0.03',
		'h2' => preg_split( '/\s+–\s+/u', $nazwa )[0], 'wersja' => "$waga / $dl",
		'tabela' => array( 'Marka' => 'Lucky John', 'Model' => $mk === 's_z' ? 'S-2-Z (4 g) / S-3-Z (7 g)' : ( $mk === 'peip' ? 'Peip 40 / Peip 50' : $model ), 'Kolor' => $kol_a, 'Waga' => $waga, 'Długość' => $dl,
			'Rozmiar kotwiczki' => $hak ? '#' . $hak : '', 'Zalecana głębokość' => $mk === 's_z' ? ( $waga === '4 g' ? '0–4 m' : '0–7 m' ) : '', 'Opakowanie' => '1 szt.' ),
	);
}
$P[] = array( 'sku' => 'LJ1060', 'typ' => 'kolowrotek', 'mk' => 'mebaru', 'nazwa' => 'Kołowrotek podlodowy Lucky John Mebaru 6 cm – z długą stopką, 67 g', 'cena' => '59.90', 'stan' => 3,
	'kat' => array( 'kolowrotki-podlodowe' ), 'marka' => 'Lucky John', 'typy' => 'PP', 'podtytul' => '', 'waga_kg' => '0.15',
	'attr' => array( 'pa_marka' => 'Lucky John', 'pa_model' => 'Mebaru' ), 'h2' => 'Kołowrotek podlodowy Lucky John Mebaru 6 cm', 'wersja' => '',
	'tabela' => array( 'Marka' => 'Lucky John', 'Model' => 'Mebaru (LJ1060)', 'Średnica szpuli' => '6 cm', 'Łożyska' => '2', 'Hamulec' => 'Star Drag', 'Blokada cofania' => 'natychmiastowa', 'Grzechotka' => 'mechaniczna, wyłączana', 'Korpus i szpula' => 'tworzywo z dodatkiem włókna węglowego', 'Waga' => '67 g' ) );
$P[] = array( 'sku' => 'LJ3055', 'typ' => 'kolowrotek', 'mk' => 'maiko', 'nazwa' => 'Multiplikator podlodowy Lucky John Maiko 5,5 cm 4+1BB – przełożenie 2,6:1', 'cena' => '174.90', 'stan' => 3,
	'kat' => array( 'kolowrotki-podlodowe' ), 'marka' => 'Lucky John', 'typy' => 'PPP', 'podtytul' => '', 'waga_kg' => '0.25',
	'attr' => array( 'pa_marka' => 'Lucky John', 'pa_model' => 'Maiko' ), 'h2' => 'Multiplikator podlodowy Lucky John Maiko 5,5 cm', 'wersja' => '',
	'tabela' => array( 'Marka' => 'Lucky John', 'Model' => 'Maiko (LJ3055)', 'Średnica szpuli' => '5,5 cm', 'Łożyska' => '4 kulkowe + 1 oporowe', 'Przełożenie' => '2,6:1', 'Pojemność szpuli' => '80 m / 0,25 mm', 'Hamulec' => 'Star Drag', 'Blokada cofania' => 'natychmiastowa', 'Korpus i szpula' => 'grafit', 'Przekładnia' => 'mosiężna', 'Waga' => '152 g' ) );
$P[] = array( 'sku' => 'LJ114SET', 'typ' => 'zestaw', 'mk' => 'zestaw_balans', 'nazwa' => 'Zestaw podlodowy Lucky John na balansówki – wędka 41 cm, żyłka i balansówka Classic', 'cena' => '124.90', 'stan' => 3,
	'kat' => array( 'zestawy-podlodowe' ), 'marka' => 'Lucky John', 'typy' => 'KPPP', 'podtytul' => 'Wędka + żyłka 0,16 mm + balansówka Classic – gotowe do łowienia.', 'waga_kg' => '0.15', 'paczka' => '50x8x8',
	'alty' => array( 0 => 'zestaw w opakowaniu', 1 => 'wędka z zestawu', 2 => 'balansówka Classic z zestawu', 3 => 'żyłka MGC 0,16 mm z zestawu' ),
	'attr' => array( 'pa_marka' => 'Lucky John', 'pa_model' => 'Balanced Lure Set', 'pa_dlugosc' => '41 cm', 'pa_metoda' => 'Na balansówki' ), 'h2' => 'Zestaw podlodowy Lucky John na balansówki', 'wersja' => '',
	'tabela' => array( 'Marka' => 'Lucky John', 'Model' => 'Balanced Lure Set (LJ114SET)', 'W zestawie' => 'wędka jednoczęściowa, żyłka Lucky John MGC, balansówka Lucky John Classic', 'Długość wędki' => '41 cm', 'Żyłka' => '0,16 mm / 30 m', 'Balansówka' => 'Classic 4, kolor 12HRT', 'Waga wędki' => '20 g' ) );
$P[] = array( 'sku' => 'LJ122SET', 'typ' => 'zestaw', 'mk' => 'zestaw_mormyszka', 'nazwa' => 'Zestaw podlodowy Lucky John na mormyszkę – bałałajka, żyłka, kiwok i 2 mormyszki', 'cena' => '89.90', 'stan' => 3,
	'kat' => array( 'zestawy-podlodowe' ), 'marka' => 'Lucky John', 'typy' => 'KPPP', 'podtytul' => 'Bałałajka + żyłka + kiwok + 2 mormyszki wolframowe.', 'waga_kg' => '0.12', 'paczka' => '50x8x8',
	'alty' => array( 0 => 'zestaw w opakowaniu', 1 => 'bałałajka z kiwokiem', 2 => 'mormyszki wolframowe kulka i kropla', 3 => 'żyłka z zestawu' ),
	'attr' => array( 'pa_marka' => 'Lucky John', 'pa_model' => 'Mormyshka Set', 'pa_dlugosc' => '23 cm', 'pa_metoda' => 'Na mormyszkę' ), 'h2' => 'Zestaw podlodowy Lucky John na mormyszkę', 'wersja' => '',
	'tabela' => array( 'Marka' => 'Lucky John', 'Model' => 'Mormyshka Set (LJ122SET)', 'W zestawie' => 'wędka typu bałałajka, żyłka, kiwok, 2 mormyszki wolframowe (kulka i kropla)', 'Długość wędki' => '23 cm', 'Waga wędki' => '24 g' ) );

// adresy zdjęć z katalogu dystrybutora (CSV salmo.lv, kolejność jak w katalogu)
$LISTA = array();
foreach ( preg_split( '/\R/', (string) file_get_contents( __DIR__ . '/lucky-john-norfin-zdjecia-2026-12-10.txt' ) ) as $l ) {
	$c = preg_split( '/\s+/', trim( $l ) );
	if ( count( $c ) === 3 ) $LISTA[ $c[0] ][ (int) $c[1] ] = $c[2];
}

foreach ( $P as $d ) {
	if ( $jid = wc_get_product_id_by_sku( $d['sku'] ) ) { // istniejący SZKIC: odśwież tylko opis i SEO (ceny, zdjęcia, stany bez zmian)
		$jp = wc_get_product( $jid );
		if ( $jp && $jp->get_status() === 'draft' ) {
			$jp->set_description( pbl_opis( $O, $d['mk'], $d['h2'], $d['wersja'], $d['tabela'] ) );
			$jp->update_meta_data( 'rank_math_title', $O[ $d['mk'] ]['seo_title'] );
			$jp->update_meta_data( 'rank_math_description', $O[ $d['mk'] ]['seo_desc'] );
			$jp->save(); pbl( 'opis odświeżony: ' . $d['sku'] );
		} else pbl( 'jest już: ' . $d['sku'] );
		continue;
	}
	$p = new WC_Product_Simple();
	$p->set_name( $d['nazwa'] );
	$p->set_status( 'draft' );
	$p->set_sku( $d['sku'] );
	$p->set_regular_price( $d['cena'] );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( $d['stan'] );
	$p->set_backorders( 'no' );
	$p->set_description( pbl_opis( $O, $d['mk'], $d['h2'], $d['wersja'], $d['tabela'] ) );
	$p->set_short_description( '' );
	$p->set_weight( $d['waga_kg'] );
	$p->set_category_ids( array_filter( array_map( 'pbl_cat', $d['kat'] ) ) );
	$attrs = array(); $pos = 0;
	foreach ( $d['attr'] as $tax => $vals ) {
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
		$a->set_name( $tax ); $a->set_options( array_values( array_filter( array_map( function ( $v ) use ( $tax ) { return pbl_term( $tax, $v ); }, (array) $vals ) ) ) );
		$a->set_position( $pos++ ); $a->set_visible( true ); $a->set_variation( false );
		$attrs[ $tax ] = $a;
	}
	$p->set_attributes( $attrs );
	$zd = array();
	foreach ( str_split( $d['typy'] ) as $n => $t ) if ( isset( $LISTA[ $d['sku'] ][ $n ] ) ) $zd[ $n ] = array( $t, $LISTA[ $d['sku'] ][ $n ] );
	$ids = pbl_zdjecia( $d['sku'], $d['nazwa'], $zd, $d['alty'] ?? array() );
	if ( $ids ) { $p->set_image_id( array_shift( $ids ) ); $p->set_gallery_image_ids( $ids ); }
	$id = $p->save();
	foreach ( array_merge( array( (int) $p->get_image_id() ), $p->get_gallery_image_ids() ) as $aid ) if ( $aid ) wp_update_post( array( 'ID' => $aid, 'post_parent' => $id ) );
	update_post_meta( $id, '_pb_wysylka_dni', 6 );
	if ( ! empty( $d['paczka'] ) ) update_post_meta( $id, '_pb_paczka', $d['paczka'] );
	if ( '' !== $d['podtytul'] ) update_post_meta( $id, '_pb_podtytul', $d['podtytul'] );
	$o = $O[ $d['mk'] ];
	update_post_meta( $id, 'rank_math_title', $o['seo_title'] );
	update_post_meta( $id, 'rank_math_description', $o['seo_desc'] );
	update_post_meta( $id, 'rank_math_focus_keyword', $o['fraza'] );
	$b = get_term_by( 'slug', 'lucky-john', 'product_brand' );
	if ( $b ) wp_set_object_terms( $id, array( (int) $b->term_id ), 'product_brand' );
	pbl( sprintf( 'szkic #%d %s – %s (%s zł, %d szt., %d zdj.)', $id, $d['sku'], $d['nazwa'], $d['cena'], $d['stan'], count( $ids ) + ( $p->get_image_id() ? 1 : 0 ) ) );
}

// ---------- Norfin Aurora: produkt z wariantem rozmiaru (L / XL) ----------
if ( ! wc_get_product_id_by_sku( '703025' ) && ! wc_get_product_id_by_sku( '703025-L' ) ) {
	$nazwa = 'Rękawice-łapawice wędkarskie Norfin Aurora – zimowe, z odchylaną klapką na palce';
	$p = new WC_Product_Variable();
	$p->set_name( $nazwa );
	$p->set_status( 'draft' );
	$p->set_sku( '703025' );
	$p->set_description( pbl_opis( $O, 'aurora', 'Rękawice-łapawice wędkarskie Norfin Aurora', '', array( 'Marka' => 'Norfin', 'Model' => 'Aurora', 'Rodzaj' => 'rękawice-łapawice z odchylaną częścią na palce', 'Materiał' => 'poliester, neopren', 'Kolor' => 'brązowo-czarny', 'Rozmiary' => 'L, XL' ) ) );
	$p->set_short_description( '' );
	$p->set_weight( '0.2' );
	$p->set_category_ids( array( pbl_cat( 'akcesoria-wedkarskie' ), pbl_cat( 'rekawice-wedkarskie' ) ) );
	$a1 = new WC_Product_Attribute(); $a1->set_id( wc_attribute_taxonomy_id_by_name( 'pa_marka' ) ); $a1->set_name( 'pa_marka' ); $a1->set_options( array( pbl_term( 'pa_marka', 'Norfin' ) ) ); $a1->set_position( 0 ); $a1->set_visible( true ); $a1->set_variation( false );
	$a2 = new WC_Product_Attribute(); $a2->set_id( wc_attribute_taxonomy_id_by_name( 'pa_model' ) ); $a2->set_name( 'pa_model' ); $a2->set_options( array( pbl_term( 'pa_model', 'Aurora' ) ) ); $a2->set_position( 1 ); $a2->set_visible( true ); $a2->set_variation( false );
	$a3 = new WC_Product_Attribute(); $a3->set_id( 0 ); $a3->set_name( 'Rozmiar' ); $a3->set_options( array( 'L', 'XL' ) ); $a3->set_position( 2 ); $a3->set_visible( true ); $a3->set_variation( true );
	$p->set_attributes( array( 'pa_marka' => $a1, 'pa_model' => $a2, 'rozmiar' => $a3 ) );
	$zd = array();
	foreach ( str_split( 'PPPP' ) as $n => $t ) if ( isset( $LISTA['703025-L'][ $n ] ) ) $zd[ $n ] = array( $t, $LISTA['703025-L'][ $n ] );
	$ids = pbl_zdjecia( '703025', $nazwa, $zd, array( 1 => 'odchylana klapka na palce', 2 => 'łapawica zamknięta', 3 => 'wierzch dłoni' ) );
	if ( $ids ) { $p->set_image_id( array_shift( $ids ) ); $p->set_gallery_image_ids( $ids ); }
	$id = $p->save();
	foreach ( array( 'L', 'XL' ) as $r ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $id ); $v->set_sku( '703025-' . $r ); $v->set_attributes( array( 'rozmiar' => $r ) );
		$v->set_regular_price( '99.90' ); $v->set_manage_stock( true ); $v->set_stock_quantity( 2 ); $v->set_backorders( 'no' ); $v->set_status( 'publish' );
		$v->save();
	}
	WC_Product_Variable::sync( $id );
	update_post_meta( $id, '_pb_wysylka_dni', 6 );
	update_post_meta( $id, '_pb_podtytul', '-' );
	update_post_meta( $id, 'rank_math_title', $O['aurora']['seo_title'] );
	update_post_meta( $id, 'rank_math_description', $O['aurora']['seo_desc'] );
	update_post_meta( $id, 'rank_math_focus_keyword', $O['aurora']['fraza'] );
	$b = get_term_by( 'slug', 'norfin', 'product_brand' );
	if ( $b ) wp_set_object_terms( $id, array( (int) $b->term_id ), 'product_brand' );
	pbl( "szkic #$id 703025 – $nazwa (99,90 zł, L 2 + XL 2 szt.)" );
}
WP_CLI::success( 'Szkice Lucky John / Norfin gotowe.' );
