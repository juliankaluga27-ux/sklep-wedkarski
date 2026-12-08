<?php
/**
 * Katalog hurtowy Lucky John / Norfin – oferta zimowa (2026-12-08).
 *
 * Strona: https://pbfish.pl/hurt-<token>/  (token w opcji pbfish_hurt_token; noindex, bez menu sklepu).
 * Panel:  WooCommerce → Hurt LJ / Norfin – wgranie nowego cennika xlsx, odświeżenie zdjęć, adres strony.
 *
 * Źródła:
 * - cennik hurtownika (xlsx, ceny NETTO PLN, kolumna Order) – zapisany w wp-content/uploads/pbfish-hurt/ (dostęp z sieci zablokowany);
 * - https://salmo.lv/Photo/SalmoCatalogEU.csv – tylko zdjęcia i marka (łączone po kodzie, zapasowo po EAN).
 * Zima = strony katalogu z kolumny „cat.” (PBH_STRONY), tylko marki z PBH_MARKI.
 * „Pobierz zamówienie” zwraca TEN SAM plik xlsx z wypełnioną kolumną Order (i przeliczonym Total).
 * Miniatury: WebP 360 px robione przy pierwszym wyświetleniu (oryginały salmo.lv ważą ~440 KB) w uploads/pbfish-hurt-min/.
 */

const PBH_MARKI  = [ 'LUCKY JOHN', 'NORFIN' ];
const PBH_GRUPY  = [ // [od strony, do strony, nazwa] – strony katalogu 2027
	[ 264, 271, 'Wędki podlodowe' ], [ 272, 274, 'Kołowrotki' ], [ 275, 276, 'Żyłki' ], [ 277, 278, 'Mormyszki' ],
	[ 279, 283, 'Balansówki' ], [ 284, 289, 'VIB i blachy pionowe' ], [ 290, 290, 'Przynęty gumowe' ], [ 291, 291, 'Pudełka' ],
	[ 292, 297, 'Świdry' ], [ 298, 316, 'Odzież zimowa' ], [ 317, 324, 'Bielizna termiczna' ], [ 325, 332, 'Czapki i rękawice' ],
	[ 333, 338, 'Skarpety' ], [ 339, 342, 'Buty zimowe' ], [ 343, 346, 'Namioty' ], [ 347, 349, 'Ogrzewacze' ],
];
const PBH_PRZYNETY = [ 'Mormyszki', 'Balansówki', 'VIB i blachy pionowe', 'Przynęty gumowe' ];
const PBH_Z_WAGA   = [ 'Mormyszki', 'Balansówki', 'VIB i blachy pionowe', 'Przynęty gumowe', 'Wędki podlodowe', 'Kołowrotki' ];
const PBH_CSV = 'https://salmo.lv/Photo/SalmoCatalogEU.csv';

function pbh_dir() {
	$d = WP_CONTENT_DIR . '/uploads/pbfish-hurt';
	if ( ! is_dir( $d ) ) wp_mkdir_p( $d );
	if ( ! file_exists( $d . '/.htaccess' ) ) {
		file_put_contents( $d . '/.htaccess', "Require all denied\n" );
		file_put_contents( $d . '/index.php', "<?php\n" );
	}
	return $d;
}
function pbh_min_dir() { $d = WP_CONTENT_DIR . '/uploads/pbfish-hurt-min'; if ( ! is_dir( $d ) ) wp_mkdir_p( $d ); return $d; }
function pbh_token() {
	$t = get_option( 'pbfish_hurt_token' );
	if ( ! $t ) { $t = wp_generate_password( 20, false ); update_option( 'pbfish_hurt_token', $t, false ); }
	return $t;
}
function pbh_url( $s = '' ) { return home_url( '/hurt-' . pbh_token() . '/' . $s ); }
function pbh_dane() {
	static $d = null;
	if ( $d === null ) { $f = pbh_dir() . '/dane.json'; $d = file_exists( $f ) ? json_decode( file_get_contents( $f ), true ) : []; }
	return $d;
}
function pbh_grupa( $strona ) {
	foreach ( PBH_GRUPY as $g ) if ( $strona >= $g[0] && $strona <= $g[1] ) return $g[2];
	return null;
}

/* ---------- xlsx: odczyt (bez bibliotek – ZipArchive + wyrażenia regularne) ---------- */

function pbh_xml_txt( $s ) { return html_entity_decode( $s, ENT_QUOTES | ENT_XML1, 'UTF-8' ); }

// Ścieżka pierwszego arkusza w archiwum.
function pbh_arkusz( ZipArchive $z ) {
	$wb   = (string) $z->getFromName( 'xl/workbook.xml' );
	$rels = (string) $z->getFromName( 'xl/_rels/workbook.xml.rels' );
	if ( preg_match( '/<sheet\b[^>]*\br:id="([^"]+)"/', $wb, $m ) && preg_match( '/<Relationship\b[^>]*\bId="' . preg_quote( $m[1], '/' ) . '"[^>]*>/', $rels, $r )
		&& preg_match( '/Target="([^"]+)"/', $r[0], $t ) ) {
		$p = ltrim( $t[1], '/' );
		return strpos( $p, 'xl/' ) === 0 ? $p : 'xl/' . $p;
	}
	return 'xl/worksheets/sheet1.xml';
}

// Zwraca [ nr wiersza => [ litera kolumny => wartość ] ].
function pbh_xlsx_wiersze( $plik, &$arkusz = null ) {
	$z = new ZipArchive();
	if ( $z->open( $plik ) !== true ) return new WP_Error( 'zip', 'To nie jest plik xlsx.' );
	$ss = [];
	if ( ( $x = $z->getFromName( 'xl/sharedStrings.xml' ) ) !== false ) {
		preg_match_all( '/<si>(.*?)<\/si>/s', $x, $m );
		foreach ( $m[1] as $si ) {
			preg_match_all( '/<t\b[^>]*>(.*?)<\/t>/s', $si, $t );
			$ss[] = pbh_xml_txt( implode( '', $t[1] ) );
		}
	}
	$arkusz = pbh_arkusz( $z );
	$s = (string) $z->getFromName( $arkusz );
	$z->close();
	$out = [];
	preg_match_all( '/<row r="(\d+)"[^>]*?(?<!\/)>(.*?)<\/row>/s', $s, $rows, PREG_SET_ORDER );
	foreach ( $rows as $row ) {
		preg_match_all( '/<c r="([A-Z]+)\d+"([^>]*?)(?:\/>|>(.*?)<\/c>)/s', $row[2], $cells, PREG_SET_ORDER );
		$w = [];
		foreach ( $cells as $c ) {
			$in = $c[3] ?? '';
			if ( $in === '' ) continue;
			if ( strpos( $c[2], 't="s"' ) !== false && preg_match( '/<v>(\d+)<\/v>/', $in, $v ) ) $val = $ss[ (int) $v[1] ] ?? '';
			elseif ( strpos( $c[2], 't="inlineStr"' ) !== false ) { preg_match_all( '/<t\b[^>]*>(.*?)<\/t>/s', $in, $t ); $val = pbh_xml_txt( implode( '', $t[1] ) ); }
			elseif ( preg_match( '/<v>(.*?)<\/v>/s', $in, $v ) ) $val = pbh_xml_txt( $v[1] );
			else continue;
			$w[ $c[1] ] = trim( $val );
		}
		$out[ (int) $row[1] ] = $w;
	}
	return $out;
}

/* ---------- CSV salmo.lv: zdjęcia i marki ---------- */

function pbh_odswiez_csv() {
	$r = wp_remote_get( PBH_CSV, [ 'timeout' => 90 ] );
	if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 200 ) return new WP_Error( 'csv', 'Nie udało się pobrać CSV z salmo.lv.' );
	$f = fopen( 'php://temp', 'w+' );
	fwrite( $f, wp_remote_retrieve_body( $r ) );
	rewind( $f );
	$h = fgetcsv( $f, 0, ';', '"', '' );
	if ( ! $h ) return new WP_Error( 'csv', 'Pusty CSV.' );
	$h[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $h[0] );
	$i = array_flip( $h );
	foreach ( [ 'Article', 'EAN', 'BrandName', 'PictureBasic' ] as $k ) if ( ! isset( $i[ $k ] ) ) return new WP_Error( 'csv', 'W CSV brak kolumny ' . $k );
	$fot = [ $i['PictureBasic'] ];
	for ( $n = 1; $n <= 9; $n++ ) if ( isset( $i[ 'Picture' . $n ] ) ) $fot[] = $i[ 'Picture' . $n ];
	$kody = []; $eany = [];
	while ( ( $w = fgetcsv( $f, 0, ';', '"', '' ) ) !== false ) {
		$kod = trim( $w[ $i['Article'] ] ?? '' );
		if ( $kod === '' ) continue;
		$zd = [];
		foreach ( $fot as $k ) { $u = trim( $w[ $k ] ?? '' ); if ( preg_match( '#^https://#', $u ) ) $zd[] = $u; }
		$num = function ( $k ) use ( $w, $i ) { $v = str_replace( ',', '.', trim( $w[ $i[ $k ] ?? -1 ] ?? '' ) ); return is_numeric( $v ) && (float) $v > 0 ? (float) $v : null; };
		$kody[ $kod ] = [ 'm' => strtoupper( trim( $w[ $i['BrandName'] ] ?? '' ) ), 'z' => $zd, 'w' => $num( 'Weight' ), 'l' => $num( 'Length1' ) ]; // Weight = g, Length1 = mm (przynęty)
		if ( ( $e = trim( $w[ $i['EAN'] ] ?? '' ) ) !== '' ) $eany[ $e ] = $kod;
	}
	fclose( $f );
	file_put_contents( pbh_dir() . '/csv.json', wp_json_encode( [ 'data' => current_time( 'Y-m-d H:i' ), 'kody' => $kody, 'eany' => $eany ] ) );
	return count( $kody );
}

/* ---------- budowa danych strony z cennika + CSV ---------- */

function pbh_cena_sklepu( $netto ) { // jak feed/build_feed.py: zakup brutto × 2, zaokrąglone do x4,90 / x9,90
	$s = $netto * 1.23 * 2;
	return max( 5 * round( ( $s + 0.1 ) / 5 ) - 0.1, 4.9 );
}

function pbh_zbuduj() {
	$plik = pbh_dir() . '/cennik.xlsx';
	if ( ! file_exists( $plik ) ) return new WP_Error( 'brak', 'Nie wgrano cennika.' );
	$csvf = pbh_dir() . '/csv.json';
	if ( ! file_exists( $csvf ) ) { $r = pbh_odswiez_csv(); if ( is_wp_error( $r ) ) return $r; }
	$csv = json_decode( file_get_contents( $csvf ), true );
	$wiersze = pbh_xlsx_wiersze( $plik, $arkusz );
	if ( is_wp_error( $wiersze ) ) return $wiersze;

	// Nagłówek: wiersz z „Item No.”; kolumny rozpoznawane po nazwach (nowy cennik może mieć inny układ).
	$hr = null; $kol = []; $dostawy = [];
	foreach ( $wiersze as $nr => $w ) {
		if ( ! in_array( 'Item No.', $w, true ) ) continue;
		$hr = $nr; $po_rrp = false;
		foreach ( $w as $l => $t ) {
			$t2 = strtolower( trim( $t ) );
			if ( strpos( $t2, 'cat.' ) === 0 ) $kol['kat'] = $l;
			elseif ( $t2 === 'info' ) $kol['info'] = $l;
			elseif ( $t2 === 'item no.' ) $kol['kod'] = $l;
			elseif ( $t2 === 'product' ) $kol['nazwa'] = $l;
			elseif ( $t2 === 'price per' ) $kol['jedn'] = $l;
			elseif ( strpos( $t2, 'barcode' ) === 0 ) $kol['ean'] = $l;
			elseif ( strpos( $t2, 'price (pln)' ) === 0 ) $kol['cena'] = $l;
			elseif ( strpos( $t2, 'discount' ) === 0 ) $kol['rabat'] = $l;
			elseif ( $t2 === 'order' ) $kol['order'] = $l;
			elseif ( $t2 === 'total' && ! isset( $kol['total'] ) ) $kol['total'] = $l;
			elseif ( strpos( $t2, 'stock' ) === 0 ) { $kol['stan'] = $l; $kol['stan_txt'] = trim( $t ); }
			elseif ( $t2 === 'rrp' ) { $kol['rrp'] = $l; $po_rrp = true; }
			elseif ( $po_rrp && preg_match( '/^\d{1,2}\.\d{1,2}\.\d{2}\.?$/', $t2 ) ) $dostawy[ $l ] = rtrim( trim( $t ), '.' );
		}
		break;
	}
	foreach ( [ 'kat', 'kod', 'nazwa', 'cena', 'order', 'total' ] as $k ) if ( empty( $kol[ $k ] ) ) return new WP_Error( 'kol', 'W cenniku nie znaleziono kolumny: ' . $k );

	$poz = [];
	foreach ( $wiersze as $nr => $w ) {
		if ( $nr <= $hr || empty( $w[ $kol['kod'] ] ) ) continue;
		$strona = (int) ( $w[ $kol['kat'] ] ?? 0 );
		$grupa  = pbh_grupa( $strona );
		if ( ! $grupa ) continue;
		$kod = $w[ $kol['kod'] ];
		$ean = $w[ $kol['ean'] ?? '' ] ?? '';
		$c   = $csv['kody'][ $kod ] ?? ( $ean !== '' && isset( $csv['eany'][ $ean ] ) ? $csv['kody'][ $csv['eany'][ $ean ] ] : null );
		$nazwa = preg_replace( '/\s+/', ' ', $w[ $kol['nazwa'] ] );
		$marka = $c['m'] ?? '';
		if ( $marka === '' ) $marka = stripos( $nazwa, 'norfin' ) !== false ? 'NORFIN' : ( stripos( $nazwa, 'lucky john' ) !== false ? 'LUCKY JOHN' : '' );
		if ( ! in_array( $marka, PBH_MARKI, true ) ) continue;
		$cena  = (float) $w[ $kol['cena'] ];
		$rabat = (float) ( $w[ $kol['rabat'] ?? '' ] ?? 0 );
		if ( $rabat >= 1 ) $rabat = $rabat / 100; // gdyby rabat wpisano jako 10 zamiast 10 %
		$netto = round( $cena * ( 1 - $rabat ), 2 );
		$dost  = [];
		foreach ( $dostawy as $l => $data ) if ( ! empty( $w[ $l ] ) && (float) $w[ $l ] > 0 ) $dost[] = [ $data, (int) $w[ $l ] ];
		$poz[] = [
			'r' => $nr, 'kod' => $kod, 'n' => trim( preg_replace( '/^(Lucky John|Norfin)\s+/i', '', $nazwa ) ),
			'm' => $marka === 'LUCKY JOHN' ? 'Lucky John' : 'Norfin', 'g' => $grupa, 's' => $strona,
			'i' => $w[ $kol['info'] ?? '' ] ?? '', 'j' => $w[ $kol['jedn'] ?? '' ] ?? '', 'e' => $ean,
			'c' => $netto, 'cb' => $cena, 'rb' => $rabat, 'rrp' => (float) ( $w[ $kol['rrp'] ?? '' ] ?? 0 ),
			'st' => (int) ( $w[ $kol['stan'] ?? '' ] ?? 0 ), 'd' => $dost, 'z' => $c['z'] ?? [],
			'ps' => pbh_cena_sklepu( $netto ),
			// waga (g) przy przynętach, wędkach i kołowrotkach; długość (mm) tylko przy przynętach – przy odzieży jednostki niepewne
			'w' => in_array( $grupa, PBH_Z_WAGA, true ) ? ( $c['w'] ?? null ) : null,
			'l' => in_array( $grupa, PBH_PRZYNETY, true ) ? ( $c['l'] ?? null ) : null,
		];
	}
	$d = [
		'zbudowano' => current_time( 'Y-m-d H:i' ), 'plik' => get_option( 'pbfish_hurt_plik', 'cennik.xlsx' ), 'csv' => $csv['data'],
		'arkusz' => $arkusz, 'kol' => $kol, 'pozycje' => $poz,
	];
	file_put_contents( pbh_dir() . '/dane.json', wp_json_encode( $d ) );
	return count( $poz );
}

// Wgranie cennika z pliku (panel albo wp-cli: wp eval 'var_dump( pbh_import("/sciezka/plik.xlsx", "nazwa.xlsx") );').
function pbh_import( $sciezka, $nazwa = '' ) {
	$test = pbh_xlsx_wiersze( $sciezka );
	if ( is_wp_error( $test ) ) return $test;
	copy( $sciezka, pbh_dir() . '/cennik.xlsx' );
	update_option( 'pbfish_hurt_plik', $nazwa ?: basename( $sciezka ), false );
	return pbh_zbuduj();
}

/* ---------- miniatury ---------- */

function pbh_min_plik( $kod, $n ) { return pbh_min_dir() . '/' . preg_replace( '/[^A-Za-z0-9._-]/', '_', $kod ) . '-' . (int) $n . '.webp'; }
function pbh_min_url( $kod, $n ) {
	$f = pbh_min_plik( $kod, $n );
	return file_exists( $f ) ? content_url( '/uploads/pbfish-hurt-min/' . basename( $f ) ) : pbh_url( 'min/' . rawurlencode( $kod ) . '/' . (int) $n );
}
function pbh_zrob_min( $url, $cel ) {
	$r = wp_remote_get( $url, [ 'timeout' => 30 ] );
	if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 200 ) return false;
	$tmp = wp_tempnam( 'pbh' );
	file_put_contents( $tmp, wp_remote_retrieve_body( $r ) );
	$ed = wp_get_image_editor( $tmp );
	$ok = false;
	if ( ! is_wp_error( $ed ) ) {
		$ed->resize( 360, 360, false );
		$ed->set_quality( 78 );
		$ok = ! is_wp_error( $ed->save( $cel, 'image/webp' ) );
	}
	@unlink( $tmp );
	return $ok;
}

/* ---------- wypełnienie zamówienia w oryginalnym xlsx ---------- */

function pbh_wypelnij( array $wybor ) {
	$d = pbh_dane();
	$K = $d['kol']['order']; $L = $d['kol']['total'];
	$mapa = [];
	foreach ( $d['pozycje'] as $p ) {
		$q = (int) ( $wybor[ $p['kod'] ] ?? 0 );
		if ( $q > 0 && $q <= 100000 ) $mapa[ $p['r'] ] = [ $q, round( $p['cb'] * ( 1 - $p['rb'] ) * $q, 2 ) ];
	}
	if ( ! $mapa ) return new WP_Error( 'pusto', 'Nie wybrano żadnej pozycji.' );
	$tmp = wp_tempnam( 'zamowienie.xlsx' );
	copy( pbh_dir() . '/cennik.xlsx', $tmp );
	$z = new ZipArchive();
	if ( $z->open( $tmp ) !== true ) return new WP_Error( 'zip', 'Nie można otworzyć cennika.' );
	$s = (string) $z->getFromName( $d['arkusz'] );
	$suma = 0;
	$s = preg_replace_callback( '/(<row r="(\d+)"[^>]*?(?<!\/)>)(.*?)(<\/row>)/s', function ( $m ) use ( $mapa, $K, $L, &$suma ) {
		$r = (int) $m[2];
		if ( ! isset( $mapa[ $r ] ) ) return $m[0];
		[ $q, $wart ] = $mapa[ $r ];
		$suma += $wart;
		$w = $m[3];
		$re = '/<c r="' . $K . $r . '"([^>]*?)(?:\/>|>.*?<\/c>)/s';
		$nowa = function ( $attr ) use ( $K, $r, $q ) { return '<c r="' . $K . $r . '"' . preg_replace( '/\s+t="[^"]*"/', '', rtrim( $attr, '/' ) ) . '><v>' . $q . '</v></c>'; };
		if ( preg_match( $re, $w ) ) $w = preg_replace_callback( $re, function ( $c ) use ( $nowa ) { return $nowa( $c[1] ); }, $w, 1 );
		elseif ( strpos( $w, '<c r="' . $L . $r . '"' ) !== false ) $w = str_replace( '<c r="' . $L . $r . '"', $nowa( '' ) . '<c r="' . $L . $r . '"', $w );
		else $w .= $nowa( '' );
		// zapisana wartość Total (Excel i tak przeliczy – fullCalcOnLoad)
		$w = preg_replace( '/(<c r="' . $L . $r . '"[^>]*>(?:<f[^>]*\/>|<f[^>]*>.*?<\/f>)?<v>)[^<]*(<\/v>)/s', '${1}' . $wart . '${2}', $w, 1 );
		return $m[1] . $w . $m[4];
	}, $s );
	// suma zamówienia: SUM(Lx:Ly) i komórki, które się do niej odwołują (np. L3 = L4232)
	$s = preg_replace( '/(<c r="' . $L . '\d+"[^>]*><f>(?:SUM\(' . $L . '\d+:' . $L . '\d+\)|' . $L . '\d+)<\/f><v>)[^<]*(<\/v>)/', '${1}' . round( $suma, 2 ) . '${2}', $s );
	$z->addFromString( $d['arkusz'], $s );
	$wb = (string) $z->getFromName( 'xl/workbook.xml' );
	if ( strpos( $wb, 'fullCalcOnLoad' ) === false ) $z->addFromString( 'xl/workbook.xml', preg_replace( '/<calcPr\b/', '<calcPr fullCalcOnLoad="1"', $wb, 1 ) );
	$z->close();
	return $tmp;
}

/* ---------- adresy: strona, miniatury, zamówienie ---------- */

add_action( 'parse_request', function () {
	$token = get_option( 'pbfish_hurt_token' );
	if ( ! $token ) return;
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$pref = 'hurt-' . $token;
	if ( strpos( $path, 'hurt-' ) !== 0 ) return;
	$czesci = explode( '/', $path );
	if ( ! hash_equals( $pref, $czesci[0] ) ) return;
	header( 'X-Robots-Tag: noindex, nofollow' );

	if ( ( $czesci[1] ?? '' ) === 'min' && isset( $czesci[3] ) ) { // miniatura
		$kod = rawurldecode( $czesci[2] ); $n = (int) $czesci[3];
		$cel = pbh_min_plik( $kod, $n );
		if ( ! file_exists( $cel ) ) {
			foreach ( pbh_dane()['pozycje'] ?? [] as $p ) if ( $p['kod'] === $kod && isset( $p['z'][ $n ] ) ) { pbh_zrob_min( $p['z'][ $n ], $cel ); break; }
		}
		if ( ! file_exists( $cel ) ) { status_header( 404 ); exit; }
		header( 'Content-Type: image/webp' );
		header( 'Cache-Control: public, max-age=2592000' );
		readfile( $cel );
		exit;
	}
	if ( ( $czesci[1] ?? '' ) === 'zamowienie' && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
		$wybor = json_decode( wp_unslash( $_POST['wybor'] ?? '' ), true );
		$plik  = is_array( $wybor ) ? pbh_wypelnij( $wybor ) : new WP_Error( 'dane', 'Brak danych.' );
		if ( is_wp_error( $plik ) ) { nocache_headers(); wp_die( esc_html( $plik->get_error_message() ) ); }
		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="PB-Fish-zamowienie-LJ-Norfin-' . current_time( 'Y-m-d' ) . '.xlsx"' );
		header( 'Content-Length: ' . filesize( $plik ) );
		readfile( $plik );
		@unlink( $plik );
		exit;
	}
	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	pbh_strona();
	exit;
}, 0 );

function pbh_strona() {
	$d = pbh_dane();
	if ( empty( $d['pozycje'] ) ) { echo '<!doctype html><meta charset="utf-8"><p>Brak danych – wgraj cennik w panelu (WooCommerce → Hurt LJ / Norfin).</p>'; return; }
	$poz = array_map( function ( $p ) {
		$p['t'] = array_map( function ( $n ) use ( $p ) { return pbh_min_url( $p['kod'], $n ); }, array_keys( $p['z'] ) );
		unset( $p['r'], $p['cb'], $p['rb'] );
		return $p;
	}, $d['pozycje'] );
	$grupy = array_values( array_unique( array_column( $poz, 'g' ) ) );
	$info  = 'Cennik: ' . $d['plik'] . ' · ' . ( $d['kol']['stan_txt'] ?? 'stan' ) . ' · zdjęcia z salmo.lv (' . $d['csv'] . ')';
	?>
<!doctype html>
<html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Hurt LJ / Norfin – zima</title>
<style>
:root{--g:#0b4f6c;--o:#e07a1f;--t:#2b3a42;--s:#6b7a83;--b:#dde5ea;--bg:#f3f6f8;--ok:#1f8a4c;--no:#c0392b}
*{box-sizing:border-box}body{margin:0;font:14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--t);background:var(--bg);padding-bottom:80px}
header{background:var(--g);color:#fff;padding:12px 16px}header h1{margin:0;font-size:18px}header p{margin:2px 0 0;font-size:12px;opacity:.8}
.f{position:sticky;top:0;z-index:5;background:#fff;border-bottom:1px solid var(--b);padding:10px 16px;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.f input[type=search]{flex:1 1 220px;padding:8px 10px;border:1px solid var(--b);border-radius:6px;font:inherit}
.f select{padding:7px;border:1px solid var(--b);border-radius:6px;font:inherit;background:#fff}
.f label{white-space:nowrap;font-size:13px}
.f .rb{background:#fff4e8;border:1px solid var(--o);border-radius:6px;padding:4px 8px;font-weight:600}.f .rb input{width:64px;padding:4px;border:1px solid var(--b);border-radius:4px;font:inherit;text-align:right}.chips{display:flex;flex-wrap:wrap;gap:6px;width:100%}
.chip{border:1px solid var(--b);background:#fff;border-radius:16px;padding:4px 10px;cursor:pointer;font:inherit;font-size:13px;color:var(--t)}
.chip.on{background:var(--g);border-color:var(--g);color:#fff}.chip small{opacity:.7}
.ile{font-size:13px;color:var(--s);margin-left:auto}
main{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px;padding:12px 16px}
.k{background:#fff;border:1px solid var(--b);border-radius:8px;display:flex;flex-direction:column;overflow:hidden}
.k.wyb{border-color:var(--o);box-shadow:0 0 0 2px var(--o)}
.im{aspect-ratio:1;background:#fff;display:flex;align-items:center;justify-content:center;cursor:zoom-in;position:relative;border-bottom:1px solid var(--b)}
.im img{max-width:100%;max-height:100%;object-fit:contain}.im .nz{color:var(--s);font-size:12px}
.im .lz{position:absolute;right:6px;bottom:6px;background:rgba(0,0,0,.55);color:#fff;font-size:11px;border-radius:10px;padding:1px 6px}
.bd{position:absolute;left:6px;top:6px;display:flex;gap:4px;flex-wrap:wrap}.bd span{font-size:10px;font-weight:700;border-radius:4px;padding:2px 5px;background:var(--o);color:#fff}
.bd span.fc{background:#7a3db8}.bd span.rp{background:var(--s)}
.o{padding:8px 10px;display:flex;flex-direction:column;gap:4px;flex:1}
.m{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--s)}.n{font-weight:600}
.kd{font-size:11px;color:var(--s);word-break:break-all}
.st .ds{color:var(--s);font-size:11px}.st .dn{color:var(--no);font-size:12px;font-weight:600}
.ww{font-size:12px;color:var(--no);font-weight:600}.ww:empty{display:none}
.wg{font-size:13px}.wg b{color:var(--g)}
.al{display:flex;gap:10px;font-size:12px}.al a{color:var(--o);font-weight:600;text-decoration:none}.al a:hover{text-decoration:underline}
.st{font-size:12px}.st b.ok{color:var(--ok)}.st b.no{color:var(--no)}
.c{display:grid;grid-template-columns:1fr auto;gap:0 8px;font-size:12px;margin-top:auto;border-top:1px dashed var(--b);padding-top:6px}
.c b{text-align:right}.c .zk{font-size:15px;color:var(--g)}.c .mz{color:var(--ok)}.c .mz.zl{color:var(--no)}
.q{display:flex;align-items:center;gap:4px;margin-top:6px}.q button{width:32px;height:32px;border:1px solid var(--b);background:#fff;border-radius:6px;font-size:18px;cursor:pointer;color:var(--g)}
.q input{width:60px;height:32px;text-align:center;border:1px solid var(--b);border-radius:6px;font:inherit}
.bar{position:fixed;left:0;right:0;bottom:0;background:var(--g);color:#fff;padding:10px 16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;z-index:6}
.bar .sm{flex:1;min-width:180px}.bar button{border:0;border-radius:6px;padding:9px 14px;font:inherit;font-weight:600;cursor:pointer}
.bar .go{background:var(--o);color:#fff}.bar .cl{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.5)}.bar button:disabled{opacity:.5;cursor:default}
.lb{position:fixed;inset:0;background:rgba(0,0,0,.85);display:none;z-index:9;align-items:center;justify-content:center;flex-direction:column;gap:10px;padding:16px}
.lb.on{display:flex}.lb img{max-width:100%;max-height:78vh;background:#fff;border-radius:6px}.lb .mi{display:flex;gap:6px;flex-wrap:wrap;justify-content:center}
.lb .mi img{width:56px;height:56px;object-fit:contain;cursor:pointer;opacity:.6}.lb .mi img.on{opacity:1;outline:2px solid var(--o)}
.lb .x{position:absolute;top:10px;right:16px;color:#fff;font-size:30px;background:none;border:0;cursor:pointer}.lb p{color:#fff;margin:0;text-align:center}
.pusto{grid-column:1/-1;text-align:center;color:var(--s);padding:40px}
</style></head><body>
<header><h1>Lucky John / Norfin – oferta zimowa (hurt, ceny netto)</h1><p><?php echo esc_html( $info ); ?></p></header>
<div class="f">
	<label class="rb">Rabat dystrybutora <input type="number" id="rb" min="0" max="90" step="0.5" value="20"> %</label>
	<input type="search" id="q" placeholder="Szukaj: nazwa, kod, EAN…">
	<select id="mk"><option value="">Wszystkie marki</option><option>Lucky John</option><option>Norfin</option></select>
	<select id="so"><option value="s">Kolejność katalogu</option><option value="c">Cena rosnąco</option><option value="-c">Cena malejąco</option><option value="-mz">Marża przy RRP</option><option value="-st">Największy stan</option></select>
	<label class="rb"><input type="checkbox" id="fs"> ukryj braki (zamówienie na teraz)</label>
	<label><input type="checkbox" id="fd"> z dostawą</label>
	<label><input type="checkbox" id="fn"> NEW</label>
	<label><input type="checkbox" id="fw"> tylko wybrane</label>
	<span class="ile" id="ile"></span>
	<div class="chips" id="ch"></div>
</div>
<main id="lista"></main>
<div class="bar"><div class="sm" id="sm">Nic nie wybrano</div><button class="cl" id="ub" hidden>Usuń braki</button><button class="cl" id="cl">Wyczyść</button><button class="go" id="go" disabled>Pobierz zamówienie (xlsx)</button></div>
<div class="lb" id="lb"><button class="x" id="lbx" aria-label="Zamknij">×</button><img id="lbi" alt=""><div class="mi" id="lbm"></div><p id="lbn"></p></div>
<form id="fz" method="post" action="<?php echo esc_url( pbh_url( 'zamowienie' ) ); ?>" style="display:none"><input type="hidden" name="wybor" id="fzw"></form>
<script>
const P=<?php echo wp_json_encode( $poz ); ?>, G=<?php echo wp_json_encode( $grupy ); ?>;
const zl=v=>v.toLocaleString('pl-PL',{minimumFractionDigits:2,maximumFractionDigits:2})+' zł';
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]);
const JED={'pcs.':'szt.','pcs':'szt.','pack':'opak.','pack.':'opak.','set':'kpl.','pair':'para','pairs':'para'};
// Rabat dystrybutora (domyślnie 20 %): obniża cenę zakupu z cennika; od niej liczone nasza cena i marża. Zapamiętany w przeglądarce.
const cenaSklepu=n=>Math.max(5*Math.round((n*1.23*2+0.1)/5)-0.1,4.9);
P.forEach(p=>{p.c0=p.c});
function przelicz(){let r=parseFloat($('rb').value);if(!(r>=0&&r<=90))r=0;
 P.forEach(p=>{p.c=Math.round(p.c0*(1-r/100)*100)/100;p.ps=cenaSklepu(p.c);p.mz=p.rrp>0?(p.rrp/1.23-p.c)/(p.rrp/1.23)*100:-999})}
let W={};try{W=JSON.parse(localStorage.getItem('pbh_wybor')||'{}')||{}}catch(e){}
try{const r=localStorage.getItem('pbh_rabat');if(r!==null)document.getElementById('rb').value=r}catch(e){}
const zapisz=()=>{try{localStorage.setItem('pbh_wybor',JSON.stringify(W))}catch(e){}};
let grp='';const $=id=>document.getElementById(id);
function chips(){const c={};P.forEach(p=>c[p.g]=(c[p.g]||0)+1);
 $('ch').innerHTML=`<button class="chip${grp?'':' on'}" data-g="">Wszystko <small>${P.length}</small></button>`+G.map(g=>`<button class="chip${g===grp?' on':''}" data-g="${esc(g)}">${esc(g)} <small>${c[g]}</small></button>`).join('')}
$('ch').onclick=e=>{const b=e.target.closest('.chip');if(!b)return;grp=b.dataset.g;chips();pokaz()};
function karta(p){const j=JED[(p.j||'').toLowerCase()]||p.j||'szt.';const q=W[p.kod]||0;
 const bd=[p.i==='NEW'?'<span>NEW</span>':'',p.i==='Final Catch'?'<span class="fc">Final Catch</span>':'',p.i==='Retail project'?'<span class="rp">Retail project</span>':''].join('');
 const dost=p.d.length?(p.st>0?'Kolejna dostawa: ':'Najbliższa dostawa: ')+p.d[0][0]+' ('+p.d[0][1]+' szt.)'+(p.d.length>1?', potem '+p.d.slice(1).map(x=>x[0]+' ('+x[1]+')').join(', '):''):(p.st>0?'':'Brak terminu dostawy w cenniku');
 const im=p.t.length?`<img loading="lazy" src="${esc(p.t[0])}" alt="">`+(p.t.length>1?`<span class="lz">${p.t.length} zdj.</span>`:''):'<span class="nz">brak zdjęcia</span>';
 const mz=p.rrp>0?`<span>Marża przy RRP</span><b class="mz${p.mz<30?' zl':''}">${zl(p.rrp/1.23-p.c)} (${Math.round(p.mz)}%)</b>`:'';
 return `<div class="k${q?' wyb':''}" data-k="${esc(p.kod)}"><div class="im">${im}<div class="bd">${bd}</div></div><div class="o">
 <div class="m">${esc(p.m)} · ${esc(p.g)} · str. ${p.s}</div><div class="n">${esc(p.n)}</div><div class="kd">${esc(p.kod)}${p.e?' · EAN '+esc(p.e):''}</div>${p.w||p.l?`<div class="wg">${p.w?'Waga: <b>'+String(p.w).replace('.',',')+' g</b>':''}${p.w&&p.l?' · ':''}${p.l?'dł. '+String(p.l).replace('.',',')+' mm':''}</div>`:''}<div class="al"><a href="https://allegro.pl/listing?string=${encodeURIComponent(p.e||p.m+' '+p.n)}&order=p" target="_blank" rel="noopener noreferrer">Allegro ↗</a><a href="https://www.ceneo.pl/;szukaj-${encodeURIComponent(p.e||p.m+' '+p.n)}" target="_blank" rel="noopener noreferrer">Ceneo ↗</a></div>
 <div class="st">Stan: ${p.st>0?'<b class="ok">'+p.st+' '+esc(j)+'</b>':'<b class="no">brak</b>'}${dost?`<div class="${p.st>0?'ds':'dn'}">${esc(dost)}</div>`:''}</div>
 <div class="c"><span>Zakup netto po rabacie / ${esc(j)}</span><b class="zk">${zl(p.c)}</b><span>RRP (brutto)</span><b>${p.rrp?zl(p.rrp):'–'}</b><span>Nasza cena (×2)</span><b>${zl(p.ps)}</b>${mz}</div>
 <div class="q"><button data-a="-1" aria-label="mniej">−</button><input type="number" min="0" step="1" value="${q||''}" placeholder="0" inputmode="numeric"><button data-a="1" aria-label="więcej">+</button></div><div class="ww">${uwaga(p,q)}</div></div></div>`}
// Ostrzeżenie, gdy zamawiana ilość przekracza stan dystrybutora (brakująca część przyjdzie z dostawy albo wcale).
function uwaga(p,q){if(!q||q<=p.st)return'';const b=q-Math.max(p.st,0);
 return '⚠ '+(p.st>0?`Na stanie tylko ${p.st} – brakuje ${b}. `:'Brak na stanie. ')+(p.d.length?'Najbliższa dostawa: '+p.d[0][0]+' ('+p.d[0][1]+' szt.)':'Brak terminu dostawy – może nie przyjść.')}
function lista(){const t=$('q').value.trim().toLowerCase(),mk=$('mk').value,so=$('so').value;
 let r=P.filter(p=>(!grp||p.g===grp)&&(!mk||p.m===mk)&&(!$('fs').checked||p.st>0)&&(!$('fd').checked||p.d.length)&&(!$('fn').checked||p.i==='NEW')&&(!$('fw').checked||W[p.kod])
  &&(!t||(p.n+' '+p.kod+' '+p.e).toLowerCase().includes(t)));
 if(so!=='s'){const k=so.replace('-',''),d=so[0]==='-'?-1:1;r=r.slice().sort((a,b)=>(a[k]-b[k])*d)}return r}
function pokaz(){const r=lista();$('ile').textContent=r.length+' poz.';$('lista').innerHTML=r.length?r.map(karta).join(''):'<div class="pusto">Brak pozycji dla wybranych filtrów.</div>'}
function suma(){let n=0,s=0,w=0,wb=0,nb=0;for(const k in W){const p=P.find(x=>x.kod===k);if(!p){delete W[k];continue}n++;s+=W[k];w+=W[k]*p.c;
  const b=W[k]-Math.min(W[k],Math.max(p.st,0));if(b>0){nb++;wb+=b*p.c}}
 $('sm').textContent=n?`Wybrane: ${n} poz., ${s} szt. · ${zl(w)} netto (${zl(w*1.23)} brutto)`+(nb?` · w tym brak na stanie: ${nb} poz. za ${zl(wb)} netto (dostępne teraz: ${zl(w-wb)})`:''):'Nic nie wybrano';$('go').disabled=!n;$('ub').hidden=!nb}
function ustaw(kod,q){q=Math.max(0,Math.min(100000,parseInt(q)||0));if(q)W[kod]=q;else delete W[kod];zapisz();suma();
 const k=document.querySelector(`.k[data-k="${CSS.escape(kod)}"]`);if(k){k.classList.toggle('wyb',!!q);k.querySelector('.q input').value=q||'';k.querySelector('.ww').innerHTML=uwaga(P.find(p=>p.kod===kod),q)}}
$('lista').addEventListener('click',e=>{const k=e.target.closest('.k');if(!k)return;const kod=k.dataset.k;
 const b=e.target.closest('.q button');if(b){ustaw(kod,(W[kod]||0)+ +b.dataset.a);return}
 if(e.target.closest('.im'))lb(P.find(p=>p.kod===kod),0)});
$('lista').addEventListener('change',e=>{if(e.target.matches('.q input'))ustaw(e.target.closest('.k').dataset.k,e.target.value)});
['q','mk','so','fs','fd','fn','fw'].forEach(id=>$(id).addEventListener(id==='q'?'input':'change',pokaz));
// Usuń braki: pozycje bez stanu znikają z zamówienia, ilości ponad stan są zmniejszane do stanu.
$('ub').onclick=()=>{let u=0,z=0;for(const k in W){const p=P.find(x=>x.kod===k);if(!p)continue;if(p.st<=0){u++}else if(W[k]>p.st){z++}}
 if(!confirm(`Usunąć ${u} poz. bez stanu`+(z?` i zmniejszyć ${z} poz. do ilości na stanie`:'')+'?'))return;
 for(const k in W){const p=P.find(x=>x.kod===k);if(!p)continue;if(p.st<=0)delete W[k];else if(W[k]>p.st)W[k]=p.st}zapisz();suma();pokaz()};
$('cl').onclick=()=>{if(confirm('Wyczyścić całe zamówienie?')){W={};zapisz();suma();pokaz()}};
$('go').onclick=()=>{$('fzw').value=JSON.stringify(W);$('fz').submit()};
let LP=null;function lb(p,i){if(!p||!p.z.length)return;LP=p;$('lbi').src=p.z[i];$('lbn').textContent=p.m+' '+p.n+' · '+p.kod;
 $('lbm').innerHTML=p.z.length>1?p.t.map((u,j)=>`<img src="${esc(u)}" data-i="${j}" class="${j===i?'on':''}" alt="">`).join(''):'';$('lb').classList.add('on')}
$('lbm').onclick=e=>{if(e.target.dataset.i!==undefined)lb(LP,+e.target.dataset.i)};
$('lbx').onclick=()=>$('lb').classList.remove('on');$('lb').onclick=e=>{if(e.target.id==='lb')$('lb').classList.remove('on')};
document.addEventListener('keydown',e=>{if(e.key==='Escape')$('lb').classList.remove('on')});
$('rb').addEventListener('input',()=>{try{localStorage.setItem('pbh_rabat',$('rb').value)}catch(e){}przelicz();pokaz();suma()});
przelicz();chips();pokaz();suma();
</script>
</body></html>
	<?php
}

/* ---------- panel: WooCommerce → Hurt LJ / Norfin ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Hurt Lucky John / Norfin', 'Hurt LJ / Norfin', 'manage_woocommerce', 'pbfish-hurt', 'pbh_panel' );
}, 60 );

add_action( 'admin_post_pbfish_hurt', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Brak uprawnień.' );
	check_admin_referer( 'pbfish_hurt' );
	$msg = '';
	if ( ! empty( $_FILES['cennik']['tmp_name'] ) ) {
		$r = pbh_import( $_FILES['cennik']['tmp_name'], sanitize_file_name( $_FILES['cennik']['name'] ) );
		$msg = is_wp_error( $r ) ? 'Błąd: ' . $r->get_error_message() : "Cennik wgrany – $r pozycji zimowych.";
	} elseif ( isset( $_POST['csv'] ) ) {
		$r = pbh_odswiez_csv();
		if ( ! is_wp_error( $r ) ) $r = pbh_zbuduj();
		$msg = is_wp_error( $r ) ? 'Błąd: ' . $r->get_error_message() : "Zdjęcia odświeżone – $r pozycji.";
	}
	set_transient( 'pbh_msg', $msg, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=pbfish-hurt' ) );
	exit;
} );

function pbh_panel() {
	$d = pbh_dane();
	if ( $m = get_transient( 'pbh_msg' ) ) { delete_transient( 'pbh_msg' ); echo '<div class="notice notice-info"><p>' . esc_html( $m ) . '</p></div>'; }
	echo '<div class="wrap"><h1>Hurt Lucky John / Norfin – oferta zimowa</h1>';
	echo '<p><strong>Strona z ofertą:</strong> <a href="' . esc_url( pbh_url() ) . '" target="_blank">' . esc_html( pbh_url() ) . '</a><br><small>Adres prywatny (nie podawaj publicznie – zawiera ceny hurtowe), niewidoczny dla Google.</small></p>';
	if ( ! empty( $d['pozycje'] ) ) {
		$bez = count( array_filter( $d['pozycje'], function ( $p ) { return ! $p['z']; } ) );
		echo '<p>Cennik: <b>' . esc_html( $d['plik'] ) . '</b>, ' . count( $d['pozycje'] ) . ' pozycji zimowych (' . esc_html( implode( ', ', PBH_MARKI ) ) . "), bez zdjęcia: $bez. Zbudowano: " . esc_html( $d['zbudowano'] ) . ', zdjęcia z CSV: ' . esc_html( $d['csv'] ) . '.</p>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
	wp_nonce_field( 'pbfish_hurt' );
	echo '<input type="hidden" name="action" value="pbfish_hurt"><h2>Nowy cennik</h2><p>Plik xlsx od hurtownika (ten sam układ: kolumny cat., Item No., Product, Price (PLN), Order, Total, Stock, RRP).</p>';
	echo '<p><input type="file" name="cennik" accept=".xlsx"> <button class="button button-primary">Wgraj cennik</button></p></form>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'pbfish_hurt' );
	echo '<input type="hidden" name="action" value="pbfish_hurt"><input type="hidden" name="csv" value="1"><h2>Zdjęcia</h2><p>Pobiera aktualny katalog CSV z salmo.lv (nowe produkty, zdjęcia).</p><p><button class="button">Odśwież zdjęcia</button></p></form></div>';
}
