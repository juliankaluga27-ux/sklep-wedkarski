<?php
/**
 * Jednorazowo (2026-12-11): unikalne treści KOLORÓW dla 21 produktów Lucky John (balansówki, blachy), żeby karty kolorów
 * jednego modelu nie były duplikatami (Google/AI). Teksty: Opus (research doboru kolorów + zdjęcia), sprawdzone – lucky-john-kolory-2026-12-11.json.
 * - akapit o kolorze przed listą zalet, pytanie o kolor jako pierwsze w FAQ;
 * - własny tytuł i opis Google (meta _pb_seo_wlasne – warianty.php ich nie nadpisuje);
 * - poprawione nazwy 3 kolorów odczytanych wcześniej z miniatur (114, 62, 31RT): nazwa, adres (stary → 301 przez _wp_old_slug), atrybut Kolor, alty.
 * Idempotentne (akapit nie jest dodawany drugi raz). Ceny, stany, zdjęcia bez zmian.
 * Uruchomienie: docker compose run --rm -T cli wp eval-file /setup/jednorazowe/lucky-john-kolory-2026-12-11.php
 */
defined( 'ABSPATH' ) || exit;
$K = json_decode( (string) file_get_contents( __DIR__ . '/lucky-john-kolory-2026-12-11.json' ), true );
if ( ! $K ) WP_CLI::error( 'Brak pliku z tekstami kolorów.' );

// [ id => [ stara nazwa koloru (żeńska), nowa (żeńska), slug terminu pa_kolor, nowa nazwa atrybutu ] ]
$POPRAWKI = array(
	1069 => array( 'fioletowa w czerwone pręgi', 'fioletowo-żółta w czarne pręgi', '114', 'fioletowo-żółty w czarne pręgi (114)' ),
	1113 => array( 'czerwona w żółte pręgi', 'czerwona w białe pręgi', '62', 'czerwony w białe pręgi (62)' ),
	1239 => array( 'żółta z czarnym grzbietem', 'seledynowa z czarnym grzbietem', '31rt', 'seledynowy z czarnym grzbietem (31RT)' ),
);

foreach ( $K as $id => $k ) {
	if ( $id === 'zrodla' ) continue;
	$p = wc_get_product( (int) $id );
	if ( ! $p ) { WP_CLI::warning( "brak #$id" ); continue; }
	$opis = $p->get_description();

	if ( isset( $POPRAWKI[ $id ] ) ) {
		[ $stara, $nowa, $tslug, $tnazwa ] = $POPRAWKI[ $id ];
		if ( strpos( $p->get_name(), $stara ) !== false ) {
			$nazwa = str_replace( $stara, $nowa, $p->get_name() );
			$p->set_name( $nazwa );
			$p->set_slug( sanitize_title( $nazwa ) ); // WordPress zapisze stary adres w _wp_old_slug → 301
			$opis = str_replace( $stara, $nowa, $opis );
			foreach ( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) as $a ) {
				$alt = (string) get_post_meta( $a, '_wp_attachment_image_alt', true );
				if ( strpos( $alt, $stara ) !== false ) update_post_meta( $a, '_wp_attachment_image_alt', str_replace( $stara, $nowa, $alt ) );
			}
			WP_CLI::log( "  #$id nazwa: $nazwa" );
		}
		$t = get_term_by( 'slug', $tslug, 'pa_kolor' );
		if ( $t && $t->name !== $tnazwa ) { wp_update_term( $t->term_id, 'pa_kolor', array( 'name' => $tnazwa ) ); WP_CLI::log( "  kolor $tslug → $tnazwa" ); }
		$opis = preg_replace( '/(<strong>Kolor<\/strong><\/td><td>)[^<]*/u', '${1}' . $tnazwa, $opis, 1 );
	}

	if ( strpos( $opis, 'class="pb-kolor"' ) === false ) {
		$akapit = preg_replace( '/^<p>/', '<p class="pb-kolor">', trim( $k['kolor_html'] ), 1 );
		$poz = strpos( $opis, '<ul>' );
		$opis = $poz !== false ? substr( $opis, 0, $poz ) . $akapit . substr( $opis, $poz ) : $opis . $akapit;
		$faq = '<p><strong>' . esc_html( $k['faq'][0] ) . '</strong><br>' . esc_html( $k['faq'][1] ) . '</p>';
		$opis = str_replace( '<h3>Najczęstsze pytania</h3>', '<h3>Najczęstsze pytania</h3>' . $faq, $opis );
	}
	$p->set_description( $opis );
	$p->update_meta_data( '_pb_seo_wlasne', 1 );
	$p->update_meta_data( 'rank_math_title', $k['seo_title'] );
	$p->update_meta_data( 'rank_math_description', $k['seo_desc'] );
	$p->save();
	WP_CLI::log( "  #$id " . $k['seo_title'] );
}
WP_CLI::success( 'Treści kolorów Lucky John gotowe.' );
