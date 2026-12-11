<?php
/**
 * Czytelne nazwy kolorów przynęt zamiast kodów dostawcy (NA, NK, SR…).
 * Uruchamiane przez server/apply.sh (po warianty.php):  wp eval-file /setup/kolory.php
 *
 * Opisy odczytane ze zdjęć produktów (2026-12-01). Ten sam kod = ten sam kolor u Iron Wolf
 * (np. SR w Tango i Salsie). Kod zostaje w nawiasie w parametrach i w SKU (zamówienia u dostawcy).
 * - atrybut Kolor (parametry, opis): forma męska „kolor srebrno-niebieski (NA)”
 * - nazwa produktu: forma żeńska, bez kodu „Balansówka … Ice Loke srebrno-niebieska”
 * Idempotentne: zamienia tylko tam, gdzie jeszcze jest sam kod.
 */

$KOLORY = array(
	// kod  => array( męski (atrybut),         żeński (nazwa produktu) )
	'TX'  => array( 'zielono-żółty w pręgi',    'zielono-żółta w pręgi' ),
	'NA'  => array( 'srebrno-niebieski',        'srebrno-niebieska' ),
	'TG'  => array( 'zielony brokatowy',        'zielona brokatowa' ),
	'TN'  => array( 'srebrny w pręgi',          'srebrna w pręgi' ),
	'NK'  => array( 'srebrno-pomarańczowy',     'srebrno-pomarańczowa' ),
	'TB'  => array( 'turkusowy w pręgi',        'turkusowa w pręgi' ),
	'H'   => array( 'niebiesko-złoty UV',       'niebiesko-złota UV' ),
	'C'   => array( 'niebieski w pręgi',        'niebieska w pręgi' ),
	'SR'  => array( 'czarno-pomarańczowy',      'czarno-pomarańczowa' ),
	'RY'  => array( 'żółto-czerwony',           'żółto-czerwona' ),
	'SB'  => array( 'niebiesko-różowy',         'niebiesko-różowa' ),
	'MIX' => array( 'biało-tęczowy',            'biało-tęczowa' ),
	'CR'  => array( 'oliwkowo-złoty',           'oliwkowo-złota' ),
	'CG'  => array( 'miedziany w czerwone kropki', 'miedziana w czerwone kropki' ), // 2026-12-11: zdjęcie – czerwone kropki, nie brokat
	'SRY' => array( 'limonkowo-czerwony',       'limonkowo-czerwona' ),
	'SGR' => array( 'czarno-złoty z czerwonym spodem', 'czarno-złota' ), // 2026-12-11
	'SC'  => array( 'srebrny brokatowy',        'srebrna brokatowa' ),
	'SG'  => array( 'złoto-biały',              'złoto-biała' ),
	'CS'  => array( 'miedziano-biały',          'miedziano-biała' ),
	'TGX' => array( 'czarny z czerwoną głową',  'czarna z czerwoną głową' ),
	'PMY' => array( 'zielono-żółty w cętki',    'zielono-żółta w cętki' ),
);

function pbk( $m ) { WP_CLI::log( '  ' . $m ); }
WP_CLI::log( '== Kolory' );

// 1. Atrybut Kolor: nazwa „opis (KOD)”, slug bez zmian (kod).
foreach ( $KOLORY as $kod => list( $m, $f ) ) {
	$t = get_term_by( 'slug', strtolower( $kod ), 'pa_kolor' );
	if ( ! $t ) continue;
	$nazwa = "$m ($kod)";
	if ( $t->name !== $nazwa ) { wp_update_term( $t->term_id, 'pa_kolor', array( 'name' => $nazwa ) ); pbk( "Kolor $kod → $nazwa" ); }
}

// 2. Produkty (proste i z wariantami): nazwa, opis, krótki opis, tytuł SEO.
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ), 'type' => array( 'simple', 'variable' ) ) ) as $p ) {
	$terms = wc_get_product_terms( $p->get_id(), 'pa_kolor' );
	if ( ! $terms ) continue;
	$kod = strtoupper( $terms[0]->slug );
	if ( ! isset( $KOLORY[ $kod ] ) ) continue;
	list( $m, $f ) = $KOLORY[ $kod ];
	$q = preg_quote( $kod, '/' );
	$zmiana = false;

	// Nazwa: „… Ice Loke NA – na okonia…” → „… Ice Loke srebrno-niebieska – na okonia…”
	$n  = $p->get_name();
	$nn = preg_replace( '/\s' . $q . '(?=\s+[–-]\s|$)/u', ' ' . $f, $n, 1 );
	if ( $nn !== $n ) { $p->set_name( $nn ); $zmiana = true; }

	foreach ( array( 'description', 'short_description' ) as $pole ) {
		$t  = $p->{"get_$pole"}();
		$nt = $t;
		$nt = preg_replace( '/kolor <strong>' . $q . '<\/strong>/u', 'kolor <strong>' . $m . ' (' . $kod . ')</strong>', $nt );
		$nt = preg_replace( '/kolor ' . $q . '(?=[.,\s]|$)/u', 'kolor ' . $m . ' (' . $kod . ')', $nt );
		$nt = preg_replace( '/(<strong>Kolor<\/strong><\/td><td>)' . $q . '</u', '${1}' . $m . ' (' . $kod . ')<', $nt );
		$nt = preg_replace( '/(<h2>[^<]*?)\s' . $q . '(?=\s+[–-]\s|<)/u', '${1} ' . $f, $nt );
		if ( $nt !== $t ) { $p->{"set_$pole"}( $nt ); $zmiana = true; }
	}
	$rt = $p->get_meta( 'rank_math_title' );
	if ( $rt && preg_match( '/\s' . $q . '$/u', $rt ) ) { $p->update_meta_data( 'rank_math_title', preg_replace( '/\s' . $q . '$/u', ' ' . $f, $rt ) ); $zmiana = true; }

	if ( $zmiana ) { $p->save(); pbk( "$kod: $nn" ); }
}

WP_CLI::success( 'Kolory opisane.' );
