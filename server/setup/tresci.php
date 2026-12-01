<?php
/**
 * Korekty treści produktów. Uruchamiane przez server/apply.sh:  wp eval-file /setup/tresci.php
 *
 * 1. Tylko okoń (decyzja właściciela 2026-12-01): spod lodu nie wolno tu łowić sandacza ani szczupaka,
 *    więc nazwy, opisy i SEO nie wspominają innych ryb. Te same zmiany są w feed/ (przyszłe importy).
 * 2. Podtytuł balansówek na karcie produktu.
 * Idempotentne: zamienia tylko stare sformułowania.
 */

$ZAMIANY = array(
	' – na okonia, sandacza i szczupaka'                    => ' – na okonia',
	' – błystka pionowa na okonia i sandacza'               => ' – błystka pionowa na okonia',
	' – na sandacza i okonia'                               => ' – na okonia',
	' – na sandacza, okonia i szczupaka.'                   => ' – na okonia.',
	'Okoń, sandacz i szczupak spod lodu.'                   => 'Okoń spod lodu.',
	'Okoń, sandacz, szczupak.'                              => 'Okoń.',
	'na okonia i sandacza spod lodu'                        => 'na okonia spod lodu',
	'Na sandacza i szczupaka lepiej sięgnąć po'             => 'Na duże okonie i przy zaczepach lepiej sięgnąć po',
	'balansówki na zimowe drapieżniki?'                     => 'balansówki na zimowego okonia?',
	'chętniej biorą je sandacz oraz szczupak.'              => 'chętniej biorą je duże okonie.',
	' Tam, gdzie żeruje szczupak, warto dodać przypon wolframowy.' => '',
	'sprawdzona przynęta na zimowe drapieżniki.'            => 'sprawdzona przynęta na zimowego okonia.',
	'mocniejszy uciąg i większe drapieżniki.'               => 'mocniejszy uciąg i większe okonie.',
	'do łowienia drapieżników spod lodu.'                   => 'do łowienia okoni spod lodu.',
	'i przy polowaniu na sandacza.'                         => 'i przy polowaniu na duże okonie.',
	'przynęt na sandacza i dużego okonia spod lodu.'        => 'przynęt na dużego okonia spod lodu.',
	'z łodzi na sandacza i okonia oraz'                     => 'z łodzi na okonia oraz',
	'uniwersalna na okonia i sandacza,'                     => 'uniwersalna na okonia,',
	'Skuteczny na jazgarza, okonia i sandacza'              => 'Skuteczny na okonia',
	'przeznaczony głównie do łowienia sandacza, skuteczny także na okonia i szczupaka.' => 'przeznaczony do łowienia dużych okoni.',
	' Doskonale sprawdzi się także przy sieji, pstrągu tęczowym i potokowym.' => '',
	'sielawa, sieja, pstrąg'                                => 'okoń',
	'do łowienia okoni i mniejszych szczupaków spod lodu.'  => 'do łowienia okoni spod lodu.',
	'okoń, mniejszy szczupak, blachy, balansówki'           => 'okoń, blachy, balansówki',
	'na głębsze miejsca, większe okonie oraz sandacza i szczupaka.' => 'na głębsze miejsca i większe okonie.',
);
$PODTYTUL_BALANSOWKI = 'Do połowu okoni. Warstwa UV.';

function pbt( $m ) { WP_CLI::log( '  ' . $m ); }
WP_CLI::log( '== Treści (tylko okoń, podtytuły)' );

$zmienione = 0;
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	$zmiana = false;
	$n = strtr( $p->get_name(), $ZAMIANY );
	if ( $n !== $p->get_name() ) { $p->set_name( $n ); $zmiana = true; }
	foreach ( array( 'description', 'short_description' ) as $pole ) {
		$t = $p->{"get_$pole"}();
		$nt = strtr( $t, $ZAMIANY );
		if ( $nt !== $t ) { $p->{"set_$pole"}( $nt ); $zmiana = true; }
	}
	foreach ( array( 'rank_math_title', 'rank_math_description' ) as $m ) {
		$t = (string) $p->get_meta( $m );
		$nt = strtr( $t, $ZAMIANY );
		if ( $nt !== $t ) { $p->update_meta_data( $m, $nt ); $zmiana = true; }
	}
	if ( has_term( 'balansowki', 'product_cat', $p->get_id() ) && $p->get_meta( '_pb_podtytul' ) !== $PODTYTUL_BALANSOWKI ) {
		$p->update_meta_data( '_pb_podtytul', $PODTYTUL_BALANSOWKI );
		$zmiana = true;
	}
	if ( $zmiana ) { $p->save(); $zmienione++; }
}
pbt( "zmienione produkty: $zmienione" );

// Kontrola: czy zostały sandacz/szczupak? (sielawa i sieja zostają w wędkach Muikko i S2-Spot - sprzęt specjalistyczny)
$zostalo = array();
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	$t = $p->get_name() . ' ' . $p->get_description() . ' ' . $p->get_short_description() . ' ' . $p->get_meta( 'rank_math_description' );
	if ( preg_match( '/sandacz|szczupak|drapieżn|jazgarz|pstrąg/iu', $t ) ) $zostalo[] = $p->get_name();
}
if ( $zostalo ) WP_CLI::warning( 'Nadal wspominają inne ryby: ' . implode( '; ', $zostalo ) );

WP_CLI::success( 'Treści poprawione.' );
