<?php
/**
 * Strony marek (WooCommerce → Produkty → Marki): /marka/iron-wolf/, /marka/larus/. Idempotentne.  wp eval-file /setup/marki.php
 * Opisy marek: teksty właściciela (2026-12-05). Produkty przypisywane do marki na podstawie atrybutu „Marka” (pa_marka).
 * Linki w opisach liczone na bieżąco (SKU / slug kategorii), więc nie psują się po zmianie adresów produktów.
 */
function pbm( $m ) { WP_CLI::log( '  ' . $m ); }
WP_CLI::log( '== Marki' );
if ( ! taxonomy_exists( 'product_brand' ) ) { WP_CLI::warning( 'Brak modułu Marki w WooCommerce' ); return; }

update_option( 'woocommerce_brand_permalink', 'marka' ); // pbfish.pl/marka/iron-wolf/

$link_p = function ( $sku, $tekst ) { $id = wc_get_product_id_by_sku( $sku ); return $id ? '<a href="' . esc_url( get_permalink( $id ) ) . '">' . $tekst . '</a>' : $tekst; };
$link_k = function ( $slug, $tekst ) { $t = get_term_by( 'slug', $slug, 'product_cat' ); return $t ? '<a href="' . esc_url( get_term_link( $t ) ) . '">' . $tekst . '</a>' : $tekst; };

$MARKI = array(
	'iron-wolf' => array(
		'nazwa' => 'Iron Wolf',
		'opis'  => '<h2>Iron Wolf — sprzęt do wędkarstwa podlodowego</h2>'
			. '<p>Iron Wolf to litewska marka sprzętu wędkarskiego, która oferuje szeroki wybór wyposażenia do łowienia spod lodu. W jej ofercie znajdziesz '
			. $link_k( 'wedki-iron-wolf', 'wędki zimowe' ) . ', ' . $link_k( 'balansowki', 'balansówki' ) . ', ' . $link_k( 'blachy-podlodowe', 'blaszki podlodowe' ) . ' i ' . $link_k( 'przynety-vib', 'przynęty VIB' )
			. '. Różnorodność modeli pozwala dobrać zestaw zarówno do delikatnego prezentowania małych przynęt, jak i do aktywnego łowienia cięższymi wabikami.</p>'
			. '<p>Wędka powinna pasować do wybranej metody i przynęty. Uniwersalny ' . $link_p( 'MEZ-MUL75H', 'Multi Ice' ) . ' współpracuje z blaszkami i balansówkami do 7 g, '
			. $link_p( 'MEZ-SSPOT24MF', 'S-Spot' ) . ' sprawdzi się przy aktywnym łowieniu, a ' . $link_p( 'SWD-2627551', 'Ice Doctor' )
			. ' jest przeznaczony do finezyjnych zestawów z mormyszką, żuczkiem, kozą czy wiedźmą. Dobierz do niej odpowiednią przynętę Iron Wolf i skompletuj zestaw na zimowe łowienie okoni spod lodu.</p>',
		'title' => 'Iron Wolf – wędki, balansówki i przynęty podlodowe | PB Fish',
		'desc'  => 'Sprzęt Iron Wolf do wędkarstwa podlodowego: wędki, balansówki, blaszki i VIB-y. Dobierz zestaw do swojej metody łowienia.',
	),
	'larus' => array(
		'nazwa' => 'Larus',
		'opis'  => '<h2>Larus — wędki podlodowe</h2>'
			. '<p>Larus to litewska marka sprzętu wędkarskiego, której oferta obejmuje również wyposażenie do łowienia spod lodu. Wędki zimowe Larus pozwalają dobrać zestaw do lekkich przynęt i delikatnych brań, a także do bardziej aktywnego łowienia z użyciem blaszek czy balansówek. Wśród modeli dostępnych w PB Fish znajdziesz między innymi '
			. $link_p( '2009000101760', 'Ice Bee' ) . ', ' . $link_p( '2009000101852', 'Winter Catch' ) . ' i ' . $link_p( '2009000101739', 'Snowflake' )
			. ' — wędki o różnych długościach i charakterystyce pracy.</p>'
			. '<p>Przy wyborze wędki warto dopasować jej czułość i moc do używanych przynęt oraz własnego stylu łowienia. Lżejszy, delikatniejszy kij ułatwia prowadzenie niewielkich przynęt i obserwowanie brań, a mocniejszy model zapewnia większą kontrolę przy cięższym zestawie. Sprawdź '
			. $link_k( 'wedki-larus', 'wędki Larus do wędkarstwa podlodowego' ) . ' i wybierz model dopasowany do swoich zimowych wypraw.</p>',
		'title' => 'Larus – wędki podlodowe i sprzęt zimowy | PB Fish',
		'desc'  => 'Poznaj wędki podlodowe Larus: Ice Bee, Winter Catch i Snowflake. Wybierz sprzęt do lekkich przynęt, czułego łowienia i zimowych wypraw.',
	),
	// Lucky John i Norfin (2026-12-10): teksty właściciela; dystrybutor w UE – SIA Lucky John Europe (Salmo Group, Ryga)
	'lucky-john' => array(
		'nazwa' => 'Lucky John',
		'opis'  => '<h2>Lucky John — sprzęt do wędkarstwa podlodowego</h2>'
			. '<p><strong>Lucky John to łotewska marka sprzętu wędkarskiego, której oferta obejmuje również wyposażenie do łowienia spod lodu.</strong> Znajdziesz w niej zimowe wędki, kołowrotki, żyłki oraz przynęty, takie jak '
			. $link_k( 'balansowki', 'balansówki' ) . '. Różne modele pozwalają skompletować zestaw do aktywnego łowienia i dopasować go do wybranej techniki oraz wielkości przynęty.</p>'
			. '<p>Przy wyborze sprzętu zwróć uwagę na jego przeznaczenie i parametry. Lekka wędka ułatwia precyzyjne prowadzenie mniejszych przynęt, a mocniejszy model zapewnia większą kontrolę podczas łowienia cięższym zestawem. Balansówkę dobierz do głębokości i sposobu prowadzenia. Sprawdź ofertę Lucky John i skompletuj wyposażenie na zimowe wyprawy podlodowe.</p>',
		'title' => 'Lucky John – sprzęt do wędkarstwa podlodowego | PB Fish',
		'desc'  => 'Poznaj sprzęt Lucky John do łowienia spod lodu: zimowe wędki, kołowrotki, żyłki i balansówki. Dobierz zestaw do swojej metody.',
	),
	'norfin' => array(
		'nazwa' => 'Norfin',
		'opis'  => '<h2>Norfin — odzież i wyposażenie na zimowe wyprawy</h2>'
			. '<p><strong>Norfin to marka kojarzona z odzieżą i wyposażeniem wędkarskim na chłodne, wymagające warunki.</strong> W ofercie znajdują się między innymi zimowe kombinezony, kurtki i spodnie, bielizna termoaktywna, obuwie oraz akcesoria, takie jak '
			. $link_k( 'rekawice-wedkarskie', 'rękawice' ) . ' i czapki. Historia marki jest związana z rozwojem odzieży do wędkarstwa zimowego i wspieraniem łotewskiej reprezentacji w wędkarstwie podlodowym.</p>'
			. '<p>Ubranie można skompletować warstwowo: bielizna termoaktywna pomaga odprowadzać wilgoć, warstwa ocieplająca zatrzymuje ciepło, a kurtka lub kombinezon chroni przed warunkami zewnętrznymi. Przy wyborze warto sprawdzić przeznaczenie konkretnego modelu, jego parametry oraz dopasowanie do poziomu aktywności. Norfin sprawdzi się podczas długich godzin nad przeręblem i innych zimowych wypraw na łowisko.</p>',
		'title' => 'Norfin – odzież na wędkarstwo podlodowe i zimowe | PB Fish',
		'desc'  => 'Odzież Norfin na zimowe wyprawy: kombinezony, kurtki, bielizna termoaktywna, obuwie i akcesoria. Dobierz ubranie do warunków na łowisku.',
	),
);

foreach ( $MARKI as $slug => $m ) {
	$t = get_term_by( 'slug', $slug, 'product_brand' );
	if ( ! $t ) { $r = wp_insert_term( $m['nazwa'], 'product_brand', array( 'slug' => $slug ) ); $tid = is_wp_error( $r ) ? 0 : $r['term_id']; pbm( 'utworzono markę ' . $m['nazwa'] ); }
	else $tid = $t->term_id;
	if ( ! $tid ) continue;
	wp_update_term( $tid, 'product_brand', array( 'name' => $m['nazwa'], 'description' => $m['opis'] ) );
	update_term_meta( $tid, 'rank_math_title', $m['title'] );
	update_term_meta( $tid, 'rank_math_description', $m['desc'] );
	// przypisanie produktów wg atrybutu Marka
	$n = 0;
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ) ) ) as $p ) {
		if ( strcasecmp( trim( (string) $p->get_attribute( 'pa_marka' ) ), $m['nazwa'] ) !== 0 ) continue;
		wp_set_object_terms( $p->get_id(), array( (int) $tid ), 'product_brand', false );
		$n++;
	}
	pbm( $m['nazwa'] . ': ' . $n . ' produktów, ' . get_term_link( $tid ) );
}

// Rank Math: strony marek w mapie strony
$s = get_option( 'rank-math-options-sitemap', array() );
$s['tax_product_brand_sitemap'] = 'on';
update_option( 'rank-math-options-sitemap', $s );
flush_rewrite_rules( false );
WP_CLI::success( 'Strony marek gotowe.' );
