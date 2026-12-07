<?php
/**
 * Jednorazowo (2026-12-07): szkice nowych produktów z faktur Straideris STR 20262226 i STR 20262259
 * (wyjazd z Litwy 2026-12-08) – przedsprzedaż 6 dni. Idempotentne: produkt o istniejącym SKU jest pomijany.
 * Ceny: zakup brutto × 2, zaokrąglone do x4,90 / x9,90 (cykady jak obecne – 39,90). Zdjęcia dołoży właściciel (GPT).
 * Uruchomienie: docker compose run --rm cli wp eval-file /setup/jednorazowe/nowe-produkty-2026-12-07.php
 */
defined( 'ABSPATH' ) || exit;

function pbn_term( $tax, $name, $parent = 0 ) {
	$t = get_term_by( 'name', $name, $tax );
	if ( $t ) return (int) $t->term_id;
	$r = wp_insert_term( $name, $tax, $parent ? array( 'parent' => $parent ) : array() );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
}
function pbn_cat( $slug ) { $t = get_term_by( 'slug', $slug, 'product_cat' ); return $t ? (int) $t->term_id : 0; }
function pbn_tabela( array $w ) {
	$h = '<h3>Specyfikacja</h3><table><tbody>';
	foreach ( $w as $k => $v ) $h .= '<tr><td><strong>' . $k . '</strong></td><td>' . $v . '</td></tr>';
	return $h . '</tbody></table>';
}
function pbn_faq( array $f ) {
	$h = '<h3>Najczęstsze pytania</h3>';
	foreach ( $f as $q => $a ) $h .= '<p><strong>' . $q . '</strong><br>' . $a . '</p>';
	return $h;
}

// ---- Nowa kategoria: Akcesoria → Torby wędkarskie ----
$akc = pbn_cat( 'akcesoria-wedkarskie' );
if ( ! pbn_cat( 'torby-wedkarskie' ) ) {
	wp_insert_term( 'Torby wędkarskie', 'product_cat', array( 'slug' => 'torby-wedkarskie', 'parent' => $akc ) );
	update_term_meta( pbn_cat( 'torby-wedkarskie' ), 'order', 8 );
	WP_CLI::log( 'kategoria Torby wędkarskie' );
}
$t = get_term_by( 'slug', 'torby-wedkarskie', 'product_cat' );
update_term_meta( $t->term_id, 'rank_math_title', 'Torby wędkarskie EVA na przynęty i akcesoria | PB Fish' );
update_term_meta( $t->term_id, 'rank_math_description', 'Wodoodporne torby wędkarskie EVA Iron Wolf z przezroczystą pokrywą – na przynęty, pudełka i drobne akcesoria. Wysyłka z Polski.' );

// ---- Metoda „Na cykady VIB” (powiązania wędka ↔ cykady) ----
pbn_term( 'pa_metoda', 'Na cykady VIB' );

$FAQ_WEDKA = array(
	'Jak dobrać wędkę podlodową?' => 'Krótkie, czułe wędki (35–60 cm) sprawdzą się przy lekkich przynętach i łowieniu blisko przerębla, dłuższe (70–75 cm) dają lepszą kontrolę nad przynętą i rybą. Moc dopasuj do wagi przynęt, którymi łowisz najczęściej.',
	'Jaki kołowrotek pasuje do wędki podlodowej?' => 'Najlepiej lekki, mały kołowrotek o płynnej pracy, np. Iron Wolf Ultra 800 (109 g) albo Microlite 800 (126 g), który dobrze balansuje krótkie zimowe wędki.',
);

$P = array();

$P[] = array( 'sku' => 'MEZ-MUL75L', 'cena' => '94.90', 'stan' => 10, 'kat' => array( 'wedki-podlodowe', 'wedki-iron-wolf' ),
	'nazwa' => 'Wędka podlodowa Iron Wolf Multi Ice Light 75 cm z 2 szczytówkami', 'podtytul' => '-',
	'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'Multi Ice Light', 'pa_dlugosc' => '75 cm', 'pa_metoda' => array( 'Na blaszki', 'Na balansówki', 'Na mormyszkę' ) ),
	'paczka' => '50x8x8', 'waga' => '0.35',
	'opis' => '<h2>Wędka podlodowa Iron Wolf Multi Ice Light 75 cm z 2 szczytówkami</h2><p><strong>Iron Wolf Multi Ice Light</strong> to uniwersalna, lżejsza wersja wędki Multi Ice o długości 75 cm. W komplecie są dwie czułe szczytówki o różnej sztywności – jedna wędka do lekkich blaszek, mniejszych balansówek i mormyszki na okonia.</p><ul><li>Blank z włókna węglowego T24</li><li>Wzmocniona szczytówka z włókna szklanego</li><li>W komplecie 2 szczytówki o różnej sztywności</li><li>Lekki, węglowy uchwyt kołowrotka z rezonatorem</li><li>Ażurowa rękojeść EVA typu „Skeleton”</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Długość' => '75 cm', 'Moc' => 'Light', 'Blank' => 'carbon T24 + szczytówka z włókna szklanego', 'Szczytówki w zestawie' => '2 szt.', 'Rękojeść' => 'EVA Skeleton' ) )
		. pbn_faq( array( 'Czym różni się Multi Ice Light od Multi Ice Hard?' => 'Wersja Light ma delikatniejsze szczytówki – lepiej pokazuje pracę lekkich blaszek, małych balansówek i mormyszki. Hard jest sztywniejsza, do cięższych balansówek i blach.' ) + $FAQ_WEDKA ),
	'seo_t' => 'Wędka podlodowa Iron Wolf Multi Ice Light 75 cm, 2 szczytówki', 'seo_d' => 'Uniwersalna wędka podlodowa Iron Wolf Multi Ice Light 75 cm – carbon T24, 2 czułe szczytówki, rękojeść EVA Skeleton. Do blaszek, balansówek i mormyszki.' );

$P[] = array( 'sku' => 'SWD-2627451', 'cena' => '79.90', 'stan' => 50, 'kat' => array( 'wedki-podlodowe', 'wedki-iron-wolf' ),
	'nazwa' => 'Wędka podlodowa Iron Wolf Ice Doctor Light 45 cm', 'podtytul' => '-', 'zdjecia_z' => 103,
	'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'Ice Doctor Light', 'pa_dlugosc' => '45 cm', 'pa_metoda' => array( 'Na mormyszkę', 'Na żuczki / beznasadki' ) ),
	'paczka' => '50x8x8', 'waga' => '0.3',
	'opis' => '<h2>Wędka podlodowa Iron Wolf Ice Doctor Light 45 cm</h2><p><strong>Ice Doctor Light 45 cm</strong> to krótka, dwuczęściowa wędka podlodowa do lekkich przynęt od 0,7 g – mormyszki i beznasadek na okonia. Bardzo czuła szczytówka sprawia, że kiwok nie jest potrzebny, a krótki blank ułatwia łowienie na siedząco, tuż przy przeręblu.</p><ul><li>Dwuczęściowa, składana konstrukcja</li><li>Dolnik z dodatkiem węgla, szczytówka z włókna szklanego</li><li>Dwie główne przelotki jednostopkowe SiC, specjalne zimowe przelotki na szczytówce</li><li>Rękojeść pokryta neoprenem – ciepła w dotyku</li><li>Do przynęt od 0,7 g</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Długość' => '45 cm', 'Waga' => 'ok. 40 g', 'Ciężar przynęty' => 'od 0,7 g', 'Konstrukcja' => '2-częściowa', 'Rękojeść' => 'neopren' ) )
		. pbn_faq( array( 'Ice Doctor Light 45 czy 55 cm?' => 'Wersja 45 cm jest wygodniejsza przy łowieniu na siedząco, blisko otworu. Dłuższa, 55 cm, daje trochę większy zakres ruchu przynętą i lepiej sprawdza się przy łowieniu na stojąco.' ) + $FAQ_WEDKA ),
	'seo_t' => 'Wędka podlodowa Iron Wolf Ice Doctor Light 45 cm', 'seo_d' => 'Krótka wędka podlodowa Ice Doctor Light 45 cm – do mormyszki i beznasadek od 0,7 g, czuła szczytówka bez kiwoka, neoprenowa rękojeść.' );

$P[] = array( 'sku' => 'MEZ-IWP29730H', 'cena' => '134.90', 'stan' => 3, 'kat' => array( 'wedki-podlodowe', 'wedki-iron-wolf' ),
	'nazwa' => 'Wędka podlodowa Iron Wolf Ice Pulse Hard 73 cm (29") – do cykad VIB i balansówek', 'podtytul' => '',
	'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'Ice Pulse Hard', 'pa_dlugosc' => '73 cm', 'pa_metoda' => array( 'Na cykady VIB', 'Na balansówki', 'Na blaszki' ) ),
	'paczka' => '80x8x8', 'waga' => '0.35',
	'opis' => '<h2>Wędka podlodowa Iron Wolf Ice Pulse Hard 73 cm</h2><p><strong>Iron Wolf Ice Pulse Hard</strong> to wędka podlodowa o długości 73 cm (29"), zaprojektowana pod małe i średnie cykady VIB. Sprawdza się też z balansówkami i blachami na okonia. Blank o „pulsującej” akcji wyraźnie przekazuje pracę cykady – czujesz każdą wibrację przynęty.</p><ul><li>Blank z wysokomodułowego włókna węglowego</li><li>„Pulsująca” akcja – dobrze pokazuje pracę cykad VIB</li><li>Przelotki SiC</li><li>Ergonomiczny uchwyt kołowrotka</li><li>Rękojeść korkowa</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Długość' => '73 cm (29")', 'Moc' => 'Hard', 'Blank' => 'carbon wysokomodułowy', 'Przelotki' => 'SiC', 'Rękojeść' => 'korek' ) )
		. pbn_faq( array( 'Jakie cykady pasują do Ice Pulse Hard?' => 'Najlepiej małe i średnie VIB-y, np. Iron Wolf 63 mm / 9,5 g. Sztywny blank nie gasi wibracji i ułatwia pewne zacięcie po braniu na opadzie.' ) + $FAQ_WEDKA ),
	'seo_t' => 'Wędka podlodowa Iron Wolf Ice Pulse Hard 73 cm – do cykad VIB', 'seo_d' => 'Wędka podlodowa Iron Wolf Ice Pulse Hard 73 cm – wysokomodułowy carbon, przelotki SiC, korek. Do cykad VIB, balansówek i blach na okonia.' );

$P[] = array( 'sku' => 'MEZ-VIB64', 'cena' => '119.90', 'stan' => 3, 'kat' => array( 'wedki-podlodowe', 'wedki-iron-wolf' ),
	'nazwa' => 'Wędka podlodowa Iron Wolf Ice VIB 64 cm – do cykad VIB', 'podtytul' => '',
	'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'Ice VIB', 'pa_dlugosc' => '64 cm', 'pa_metoda' => array( 'Na cykady VIB', 'Na balansówki' ) ),
	'paczka' => '80x8x8', 'waga' => '0.35',
	'opis' => '<h2>Wędka podlodowa Iron Wolf Ice VIB 64 cm</h2><p><strong>Iron Wolf Ice VIB</strong> to specjalistyczna wędka podlodowa o długości 64 cm do łowienia na cykady VIB. Pozwala energicznie podbić cykadę, kontrolować jej opad i pewnie zaciąć dużego okonia.</p><ul><li>Wędka projektowana pod cykady VIB</li><li>Odporne na uderzenia przelotki z tlenkiem tytanu</li><li>Długość 64 cm – wygodna kontrola przynęty na stojąco i na siedząco</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Długość' => '64 cm', 'Przeznaczenie' => 'cykady VIB, balansówki', 'Przelotki' => 'z tlenkiem tytanu, odporne na uderzenia' ) )
		. pbn_faq( array( 'Dlaczego do cykad VIB osobna wędka?' => 'Cykada stawia większy opór niż balansówka. Miękka wędka gasi jej wibrację i utrudnia zacięcie, a wędka do VIB-ów ma sztywniejszy blank, który przenosi pracę przynęty na szczytówkę.' ) + $FAQ_WEDKA ),
	'seo_t' => 'Wędka podlodowa Iron Wolf Ice VIB 64 cm – do cykad VIB', 'seo_d' => 'Wędka podlodowa Iron Wolf Ice VIB 64 cm do łowienia na cykady VIB – odporne przelotki z tlenkiem tytanu, pewne zacięcie dużego okonia.' );

$P[] = array( 'sku' => 'SWD-275010X', 'cena' => '159.90', 'stan' => 3, 'kat' => array( 'wedki-podlodowe', 'wedki-iron-wolf' ),
	'nazwa' => 'Wędka Iron Wolf Kolibri Ice 100 cm 1–11 g – spod lodu i z łodzi', 'podtytul' => '',
	'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'Kolibri Ice', 'pa_dlugosc' => '100 cm', 'pa_metoda' => array( 'Na mormyszkę', 'Na balansówki', 'Na blaszki' ) ),
	'paczka' => '80x8x8', 'waga' => '0.3',
	'opis' => '<h2>Wędka Iron Wolf Kolibri Ice 100 cm 1–11 g</h2><p><strong>Kolibri Ice</strong> to ultralekka wędka o długości 1 m z bardzo czułą szczytówką, stworzona do łowienia okoni w pionie – spod lodu i z łodzi. Zakres 1–11 g obejmuje mormyszki, balansówki i blaszki, a waga 53 g sprawia, że ręka nie męczy się nawet po całym dniu.</p><ul><li>Blank z włókna węglowego IM8</li><li>Wzmocniona szczytówka z włókna szklanego – bardzo czuła</li><li>Zdejmowana rękojeść 32 cm</li><li>Tuba chroniąca szczytówkę w komplecie</li><li>Waga tylko 53 g</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Długość' => '100 cm', 'Ciężar wyrzutu' => '1–11 g', 'Waga' => '53 g', 'Blank' => 'carbon IM8 + szczytówka z włókna szklanego', 'Rękojeść' => 'zdejmowana, 32 cm', 'W zestawie' => 'tuba na szczytówkę' ) )
		. pbn_faq( array( 'Czy Kolibri Ice nadaje się do łowienia z łodzi?' => 'Tak. Długość 1 m i czuła szczytówka sprawdzają się przy pionowym łowieniu okoni z łodzi na mormyszkę, balansówki i blaszki, a zimą – spod lodu.' ) + $FAQ_WEDKA ),
	'seo_t' => 'Wędka Iron Wolf Kolibri Ice 100 cm 1–11 g – spod lodu i z łodzi', 'seo_d' => 'Ultralekka wędka Iron Wolf Kolibri Ice 1 m, 1–11 g, 53 g – carbon IM8, czuła szczytówka. Do pionowego łowienia okoni spod lodu i z łodzi.' );

$P[] = array( 'sku' => 'RT-ML800', 'cena' => '199.90', 'stan' => 3, 'kat' => array( 'kolowrotki-podlodowe' ),
	'nazwa' => 'Kołowrotek podlodowy Iron Wolf Microlite 800 5+1BB – lekki, 126 g', 'podtytul' => '',
	'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'Microlite 800', 'pa_waga' => '126 g' ),
	'waga' => '0.3',
	'opis' => '<h2>Kołowrotek podlodowy Iron Wolf Microlite 800 5+1BB</h2><p><strong>Iron Wolf Microlite 800</strong> to lekki kołowrotek o wadze 126 g, w którym rozwiązania z wyższej klasy kołowrotków idą w parze z rozsądną ceną. Świetnie pasuje do krótkich wędek podlodowych, a latem do lekkiego spinningu UL na okonia.</p><ul><li>Korpus z kompozytu węglowego</li><li>5+1 łożysk zamkniętego typu – chronione przed wodą i pyłem</li><li>Przełożenie 5,2:1</li><li>Precyzyjny przedni hamulec z szerokimi tarczami</li><li>Odciążona, metalowa szpula z rantem ułatwiającym schodzenie żyłki</li><li>Odciążony rotor i natychmiastowa blokada wstecznego obrotu</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Rozmiar' => '800', 'Waga' => '126 g', 'Łożyska' => '5+1 (zamknięte)', 'Przełożenie' => '5,2:1', 'Hamulec' => 'przedni', 'Szpula' => 'metalowa, odciążona' ) )
		. pbn_faq( array( 'Microlite 800 czy Ultra 800?' => 'Ultra 800 jest lżejszy (109 g) i ma korpus z węgla. Microlite 800 waży 126 g, ma zamknięte łożyska i metalową szpulę – to solidny, tańszy wybór do wędki podlodowej i lekkiego spinningu.', 'Jaka żyłka na kołowrotek podlodowy?' => 'Do okonia spod lodu najczęściej żyłka lub fluorocarbon w orientacyjnym zakresie 0,10–0,18 mm – cieńsza do mormyszki, grubsza do balansówek i cykad.' ) ),
	'seo_t' => 'Kołowrotek podlodowy Iron Wolf Microlite 800 5+1BB, 126 g', 'seo_d' => 'Lekki kołowrotek Iron Wolf Microlite 800 – 126 g, 5+1 zamkniętych łożysk, przełożenie 5,2:1, metalowa szpula. Do wędki podlodowej i spinningu UL.' );

$P[] = array( 'sku' => 'KRE-241613', 'cena' => '64.90', 'stan' => 3, 'kat' => array( 'akcesoria-wedkarskie', 'torby-wedkarskie' ),
	'nazwa' => 'Torba wędkarska Iron Wolf EVA 24 × 16 × 13 cm – wodoodporna, z przezroczystą pokrywą', 'podtytul' => '',
	'attr' => array( 'pa_marka' => 'Iron Wolf' ), 'paczka' => '25x17x14', 'waga' => '0.4',
	'opis' => '<h2>Torba wędkarska Iron Wolf EVA 24 × 16 × 13 cm</h2><p>Wodoodporna <strong>torba wędkarska Iron Wolf z pianki EVA</strong> na przynęty, pudełka i drobne akcesoria. Przezroczysta pokrywa pozwala zobaczyć zawartość bez otwierania, a białe ścianki nie zmieniają odcieni przynęt – łatwo wybierzesz właściwy kolor balansówki czy blaszki, także na lodzie.</p><ul><li>Pianka EVA – wodoodporna, nie chłonie zapachów</li><li>Zgrzewane szwy</li><li>Przezroczysta pokrywa – widzisz zawartość bez otwierania</li><li>Białe ścianki nie przekłamują kolorów przynęt</li><li>Trzyma kształt, a jednocześnie jest odporna na ścieranie i zginanie</li></ul>'
		. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Wymiary' => '24 × 16 × 13 cm', 'Materiał' => 'pianka EVA', 'Pokrywa' => 'przezroczysta', 'Wodoodporność' => 'tak, zgrzewane szwy' ) )
		. '<p>Kolor obszycia pokrywy może się różnić od pokazanego na zdjęciu.</p>'
		. pbn_faq( array( 'Czy pudełka na przynęty zmieszczą się w torbie?' => 'Tak, jeśli ich wymiary nie przekraczają wnętrza torby 24 × 16 × 13 cm. Przed zakupem porównaj je z wymiarami swoich pudełek.', 'Jak czyścić torbę EVA?' => 'Wystarczy przepłukać ją wodą i wytrzeć do sucha. Pianka EVA nie chłonie zapachów ani wody.' ) ),
	'seo_t' => 'Torba wędkarska Iron Wolf EVA 24×16×13 cm – wodoodporna', 'seo_d' => 'Wodoodporna torba wędkarska Iron Wolf EVA 24×16×13 cm z przezroczystą pokrywą – na przynęty, pudełka i akcesoria. Nie chłonie zapachów.' );

foreach ( array(
	array( 'VIB-042A',  3, 'zielona w czarne pręgi z brokatem', 'zielony w czarne pręgi z brokatem (A)', false ),
	array( 'VIB-042AA', 3, 'srebrna z czerwonym brzuchem UV', 'srebrny z czerwonym brzuchem UV (AA)', true ),
	array( 'VIB-042CC', 2, 'żółto-oliwkowa w czerwone pręgi UV', 'żółto-oliwkowy w czerwone pręgi UV (CC)', true ),
	array( 'VIB-042E',  3, 'złota z czerwonym brzuchem', 'złoty z czerwonym brzuchem (E)', false ),
) as $v ) {
	list( $sku, $stan, $kz, $kolor, $uv ) = $v;
	$nazwa = 'Cykada VIB Iron Wolf 63 mm 9,5 g ' . $kz . ' – na okonia';
	$P[] = array( 'sku' => $sku, 'cena' => '39.90', 'stan' => $stan, 'kat' => array( 'przynety-vib' ),
		'nazwa' => $nazwa, 'podtytul' => '',
		'attr' => array( 'pa_marka' => 'Iron Wolf', 'pa_model' => 'VIB 63 mm', 'pa_waga' => '9,5 g', 'pa_dlugosc' => '63 mm', 'pa_kolor' => $kolor ),
		'waga' => '0.03',
		'opis' => '<h2>' . preg_replace( '/ – na okonia$/u', '', $nazwa ) . '</h2><p><strong>Cykada VIB Iron Wolf 63 mm</strong> to tonący VIB do łowienia dużych okoni spod lodu. Po energicznym podbiciu wibruje w górę, a na opadzie zatacza łuk – brania najczęściej zdarzają się właśnie na opadzie i w pauzie.'
			. ( $uv ? ' Kolor z powłoką UV daje lepszą widoczność i kontrast przy słabym świetle i w mętnej wodzie.' : '' ) . '</p><ul><li>Korpus z wysokiej jakości tworzywa z wabiącym, rybim malowaniem</li><li>Dobrze pracuje zarówno przy podbiciu, jak i na opadzie</li><li>Zasięg łuku na opadzie zależy od siły i szybkości podbicia</li><li>Mocne kółka łącznikowe i stalowe kotwiczki</li></ul>'
			. '<h3>Zastosowanie</h3><p>VIB świetnie sprawdza się zimą spod lodu oraz latem z łodzi w pionie. Prowadzenie: energiczne podbicie, przynęta wibruje w górę i zatacza łuk na opadzie – brania najczęściej na opadzie i w pauzie.</p>'
			. pbn_tabela( array( 'Marka' => 'Iron Wolf', 'Model' => 'VIB 63 mm', 'Kolor' => $kolor, 'Długość' => '63 mm', 'Waga' => '9,5 g', 'Typ' => 'tonący', 'Opakowanie' => '1 szt.' ) )
			. pbn_faq( array( 'Na jaką wędkę łowić VIB-ami spod lodu?' => 'Na sztywną wędkę podlodową przystosowaną do cięższych przynęt, np. Iron Wolf Ice VIB 64 cm albo Ice Pulse Hard 73 cm. Miękka wędka gasi pracę cykady i utrudnia zacięcie.', 'Czy VIB sprawdzi się latem?' => 'Tak. VIB to świetna przynęta do łowienia w pionie z łodzi na okonia oraz do rzutów na dalekie odległości.', 'Jak prowadzić VIB?' => 'Energiczne podbicie na 30–60 cm, żeby przynęta zawibrowała, potem kontrolowany opad i pauza. Brania najczęściej zdarzają się na opadzie – obserwuj żyłkę i szczytówkę.' ) ),
		'seo_t' => mb_substr( preg_replace( '/ – na okonia$/u', '', $nazwa ), 0, 60 ),
		'seo_d' => 'Tonąca cykada VIB Iron Wolf 63 mm / 9,5 g, ' . preg_replace( '/ \([A-Z]+\)$/', '', $kolor ) . ' – przynęta podlodowa na dużego okonia' . ( $uv ? ', powłoka UV.' : '.' ) );
}

foreach ( $P as $d ) {
	if ( wc_get_product_id_by_sku( $d['sku'] ) ) { WP_CLI::log( 'jest już: ' . $d['sku'] ); continue; }
	$p = new WC_Product_Simple();
	$p->set_name( $d['nazwa'] );
	$p->set_status( 'draft' );
	$p->set_sku( $d['sku'] );
	$p->set_regular_price( $d['cena'] );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( $d['stan'] );
	$p->set_backorders( 'no' );
	$p->set_description( $d['opis'] );
	$p->set_short_description( '' );
	if ( ! empty( $d['waga'] ) ) $p->set_weight( $d['waga'] );
	$p->set_category_ids( array_filter( array_map( 'pbn_cat', $d['kat'] ) ) );
	$attrs = array(); $pos = 0;
	foreach ( $d['attr'] as $tax => $vals ) {
		$ids = array_filter( array_map( function ( $v ) use ( $tax ) { return pbn_term( $tax, $v ); }, (array) $vals ) );
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
		$a->set_name( $tax ); $a->set_options( array_values( $ids ) ); $a->set_position( $pos++ ); $a->set_visible( true ); $a->set_variation( false );
		$attrs[ $tax ] = $a;
	}
	$p->set_attributes( $attrs );
	if ( ! empty( $d['zdjecia_z'] ) ) {
		$z = wc_get_product( $d['zdjecia_z'] );
		$p->set_image_id( $z->get_image_id() ); $p->set_gallery_image_ids( $z->get_gallery_image_ids() );
	}
	$id = $p->save();
	update_post_meta( $id, '_pb_wysylka_dni', 6 );
	if ( ! empty( $d['paczka'] ) ) update_post_meta( $id, '_pb_paczka', $d['paczka'] );
	if ( '' !== $d['podtytul'] ) update_post_meta( $id, '_pb_podtytul', $d['podtytul'] );
	update_post_meta( $id, 'rank_math_title', $d['seo_t'] );
	update_post_meta( $id, 'rank_math_description', $d['seo_d'] );
	update_post_meta( $id, 'rank_math_focus_keyword', in_array( 'przynety-vib', $d['kat'], true ) ? 'VIB podlodowy' : ( in_array( 'kolowrotki-podlodowe', $d['kat'], true ) ? 'kołowrotek podlodowy' : ( in_array( 'torby-wedkarskie', $d['kat'], true ) ? 'torba wędkarska' : 'wędka podlodowa' ) ) );
	if ( taxonomy_exists( 'product_brand' ) && ( $b = get_term_by( 'slug', 'iron-wolf', 'product_brand' ) ) ) wp_set_object_terms( $id, array( (int) $b->term_id ), 'product_brand' );
	WP_CLI::log( sprintf( 'szkic #%d %s – %s (%s zł, %d szt.)', $id, $d['sku'], $d['nazwa'], $d['cena'], $d['stan'] ) );
}
