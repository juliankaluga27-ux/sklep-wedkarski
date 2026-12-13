<?php
/**
 * Korekty treści produktów. Uruchamiane przez server/apply.sh:  wp eval-file /setup/tresci.php
 *
 * 1. Tylko okoń (decyzja właściciela 2026-12-01): spod lodu nie wolno tu łowić sandacza ani szczupaka,
 *    więc nazwy, opisy i SEO nie wspominają innych ryb. Te same zmiany są w feed/ (przyszłe importy).
 * 2. Podtytuł balansówek na karcie produktu.
 * Idempotentne: zamienia tylko stare sformułowania; opisy $NOWE i podtytuły ustawia tylko raz
 * (ręczne poprawki w panelu nie są nadpisywane). Ceny nie są tu nigdy zmieniane.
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
	'mocniejszy uciąg i większe drapieżniki.'               => 'większe okonie.', // bez uciągu (jeziora, 2026-12-11)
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
	'okoń, mniejszy szczupak, blaszki, balansówki'           => 'okoń, blaszki, balansówki',
	'na głębsze miejsca, większe okonie oraz sandacza i szczupaka.' => 'na głębsze miejsca i większe okonie.',
);

// Produkty opisane od nowa pod okonia (decyzja właściciela 2026-12-01). Klucz = SKU.
// Muikko: producent/dostawca nie podaje ciężaru wyrzutu - nie wpisujemy liczby, dopóki jej nie potwierdzimy.
$NOWE = array(
	'MEZ-IWM3075UL' => array(
		'nazwa'  => 'Wędka podlodowa Iron Wolf Muikko UL 75 cm (30") – do mormyszki na okonia',
		'krotki' => 'Ultralekka wędka podlodowa Iron Wolf Muikko UL 75 cm – monolit carbon, czuła płaska szczytówka zamiast kiwoka. Do mormyszki i najlżejszych przynęt na okonia.',
		'opis'   => '<h2>Wędka podlodowa Iron Wolf Muikko UL 75 cm (30")</h2><p><strong>Iron Wolf Muikko</strong> to ultralekka wędka podlodowa do łowienia <strong>okoni</strong> na mormyszkę i najlżejsze przynęty. Bardzo czuła, płaska szczytówka zastępuje kiwok i pokazuje nawet delikatne branie.</p><ul><li>Blank z monolitu 100% włókna węglowego</li><li>Czuła, płaska szczytówka – nie potrzebujesz kiwoka</li><li>Progresywna akcja – amortyzuje hol i ogranicza spinki</li><li>Długość 75 cm – dobra kontrola przynęty, także przy łowieniu z łodzi</li><li>Ergonomiczny uchwyt kołowrotka, rękojeść z korka</li></ul><h3>Specyfikacja</h3><table><tr><td><strong>Marka</strong></td><td>Iron Wolf</td></tr><tr><td><strong>Długość</strong></td><td>75 cm (30")</td></tr><tr><td><strong>Moc</strong></td><td>UL (ultra light)</td></tr><tr><td><strong>Blank</strong></td><td>monolit 100% carbon</td></tr><tr><td><strong>Akcja</strong></td><td>progresywna</td></tr><tr><td><strong>Szczytówka</strong></td><td>płaska, czuła (zamiast kiwoka)</td></tr><tr><td><strong>Rękojeść</strong></td><td>korek</td></tr><tr><td><strong>Przeznaczenie</strong></td><td>okoń – mormyszka, najlżejsze przynęty</td></tr></table>' . '<h3>Najczęstsze pytania</h3><p><strong>Jak dobrać wędkę podlodową na okonia?</strong><br>Krótkie, czułe wędki (35–60 cm) sprawdzą się przy lekkich przynętach i łowieniu blisko przerębla, dłuższe (70–75 cm) dają lepszą kontrolę nad przynętą i rybą. Moc dopasuj do wagi przynęt, którymi łowisz najczęściej.</p><p><strong>Jaki kołowrotek pasuje do wędki podlodowej?</strong><br>Najlepiej lekki, mały kołowrotek o płynnej pracy, np. Iron Wolf Ultra 800 (109 g), który dobrze balansuje krótkie zimowe wędki.</p>',
		'slug'   => 'wedka-podlodowa-iron-wolf-muikko-ul-75-cm-do-mormyszki-na-okonia',
	),
	'MEZ-S2SPOT28' => array(
		'nazwa'  => 'Wędka podlodowa Iron Wolf S2-Spot 71 cm (28") – na okonia, przynęty do 4 g',
		'krotki' => 'Czuła wędka podlodowa Iron Wolf S2-Spot 71 cm na okonia – do lekkich blaszek i balansówek do 4 g oraz żuczków, wiedźm i innych beznasadek.',
		'opis'   => '<h2>Wędka podlodowa Iron Wolf S2-Spot 71 cm (28")</h2><p><strong>Iron Wolf S2-Spot</strong> to czuła wędka podlodowa na <strong>okonia</strong>. Sprawdzi się z lekkimi blaszkami i balansówkami do 4 g oraz z beznasadkami: żuczkami, wiedźmami, diabełkami. Jaskrawa szczytówka z kulką ułatwia dostrzeżenie brania.</p><ul><li>Lekkie blaszki i balansówki do 4 g</li><li>Żuczki, wiedźmy i inne beznasadki</li><li>Jaskrawa kulka na szczytówce – łatwiej zauważyć branie</li><li>Nowy typ uchwytu kołowrotka, rękojeść z pianki EVA</li><li>Lekka i czuła – do delikatnych zestawów</li></ul><h3>Specyfikacja</h3><table><tr><td><strong>Marka</strong></td><td>Iron Wolf</td></tr><tr><td><strong>Długość</strong></td><td>71 cm (28")</td></tr><tr><td><strong>Przynęty</strong></td><td>do 4 g</td></tr><tr><td><strong>Rękojeść</strong></td><td>EVA</td></tr><tr><td><strong>Przeznaczenie</strong></td><td>okoń – blaszki, balansówki, beznasadki</td></tr></table>' . '<h3>Najczęstsze pytania</h3><p><strong>Jak dobrać wędkę podlodową na okonia?</strong><br>Krótkie, czułe wędki (35–60 cm) sprawdzą się przy lekkich przynętach i łowieniu blisko przerębla, dłuższe (70–75 cm) dają lepszą kontrolę nad przynętą i rybą. Moc dopasuj do wagi przynęt, którymi łowisz najczęściej.</p><p><strong>Jaki kołowrotek pasuje do wędki podlodowej?</strong><br>Najlepiej lekki, mały kołowrotek o płynnej pracy, np. Iron Wolf Ultra 800 (109 g), który dobrze balansuje krótkie zimowe wędki.</p>',
		'slug'   => 'wedka-podlodowa-iron-wolf-s2-spot-71-cm-na-okonia',
	),
);
$ZAMIANY += array(
	'łowienia na mormyszkę i sielawy.' => 'łowienia okoni na mormyszkę.',
	'łowienia na mormyszkę oraz łowienia sielawy i sieji – wszędzie tam' => 'łowienia okoni na mormyszkę – wszędzie tam',
	'– w zależności od łowionej ryby i przynęty.' => '– w zależności od przynęty i wielkości okoni.',
);

$PODTYTUL_BALANSOWKI = 'Do połowu okoni. Warstwa UV.';

function pbt( $m ) { WP_CLI::log( '  ' . $m ); }
WP_CLI::log( '== Treści (tylko okoń, podtytuły)' );

foreach ( $NOWE as $sku => $d ) {
	$id = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) continue;
	$p = wc_get_product( $id );
	if ( $p->get_meta( '_pb_nowy_opis' ) ) continue; // tylko raz - ręczne poprawki w panelu nie są nadpisywane
	$p->update_meta_data( '_pb_nowy_opis', '2026-12-01' );
	$p->set_name( $d['nazwa'] );
	$p->set_short_description( $d['krotki'] );
	$p->set_description( $d['opis'] );
	$p->set_slug( $d['slug'] ); // stary adres -> 301 (WordPress zapisuje _wp_old_slug)
	$p->update_meta_data( 'rank_math_title', preg_replace( '/\s+–.*$/u', '', $d['nazwa'] ) );
	$p->update_meta_data( 'rank_math_description', $d['krotki'] );
	$p->save();
	foreach ( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) as $img ) if ( $img ) update_post_meta( $img, '_wp_attachment_image_alt', $d['nazwa'] );
	pbt( 'opis od nowa: ' . $d['nazwa'] );
}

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
	// podtytuł ustawiany tylko, gdy pole jest puste (ręczna zmiana w panelu zostaje)
	if ( has_term( 'balansowki', 'product_cat', $p->get_id() ) && (string) $p->get_meta( '_pb_podtytul' ) === '' ) {
		$p->update_meta_data( '_pb_podtytul', $PODTYTUL_BALANSOWKI );
		$zmiana = true;
	}
	if ( $zmiana ) { $p->save(); $zmienione++; }
}
pbt( "zmienione produkty: $zmienione" );

// Adresy (slug) bez innych ryb: nowy adres z aktualnej nazwy, stary przekierowuje (WordPress zapisuje _wp_old_slug).
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	if ( ! preg_match( '/sandacz|szczupak|sielaw|siej/u', $p->get_slug() ) ) continue;
	$stary = $p->get_slug();
	$p->set_slug( sanitize_title( $p->get_name() ) );
	$p->save();
	pbt( "adres: $stary → " . $p->get_slug() );
}

// Opisy alt zdjęć produktów (SEO, dostępność): reguły z setup/obrazy-seo.php, tylko puste alty - ręczne opisy zostają.
require_once '/setup/obrazy-seo.php';
$alty = 0;
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ), 'orderby' => 'ID', 'order' => 'ASC' ) ) as $idx => $p ) {
	foreach ( pbo_zdjecia( $p ) as $id => $inf ) {
		if ( trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) !== '' ) continue;
		update_post_meta( $id, '_wp_attachment_image_alt', pbo_opis( $p, $inf['rola'], $inf['n'], $inf['waga'] ?? '', $idx )['alt'] );
		$alty++;
	}
}
pbt( "opisy alt zdjęć: uzupełniono $alty" );

// Kontrola: czy zostały inne ryby niż okoń?
$zostalo = array();
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	$t = $p->get_name() . ' ' . $p->get_description() . ' ' . $p->get_short_description() . ' ' . $p->get_meta( 'rank_math_description' );
	if ( preg_match( '/sandacz|szczupak|drapieżn|jazgarz|pstrąg|siej|sielaw|pali|stynk|vendace|whitefish|pike/iu', $t ) ) $zostalo[] = $p->get_name();
}
if ( $zostalo ) WP_CLI::warning( 'Nadal wspominają inne ryby: ' . implode( '; ', $zostalo ) );

// Bałałajka ma zintegrowany nawijak – bez kołowrotka: zamiast pytania „Jaki kołowrotek…” odpowiedź o nawijaku.
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	if ( mb_stripos( $p->get_name(), 'Bałałajka' ) === false ) continue;
	$d = $p->get_description();
	// Format z <p>…</p> albo z importu: <strong>pytanie</strong> + nowa linia + odpowiedź (do pustej linii / końca).
	$n = preg_replace( '#<strong>Jaki kołowrotek pasuje do wędki podlodowej\?</strong>(<br\s*/?>|\s)*[^<\n]*#u', '<strong>Czy do Bałałajki potrzebny jest kołowrotek?</strong>' . "\n" . 'Nie. Bałałajka ma zintegrowany nawijak na żyłkę, więc łowisz nią bez kołowrotka – wystarczy nawinąć żyłkę i zawiązać mormyszkę.', $d );
	if ( $n !== $d ) { $p->set_description( $n ); $p->save(); pbt( 'Bałałajka: opis bez kołowrotka (#' . $p->get_id() . ')' ); }
}

WP_CLI::success( 'Treści poprawione.' );
