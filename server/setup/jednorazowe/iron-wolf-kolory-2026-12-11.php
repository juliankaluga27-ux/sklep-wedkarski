<?php
/**
 * Jednorazowo (2026-12-11): unikalne treści KOLORÓW dla 28 produktów Iron Wolf (Ice Loke, Deep Luster, Swing, Salsa, Rock, Rumba, Tango, VIB 63 mm).
 * Teksty: Opus (research: Litwa salmo.lt, Norwegia, USA + zdjęcia), sprawdzone – iron-wolf-kolory-2026-12-11.json.
 * Akapit o kolorze przed zaletami, pytanie o kolor w FAQ, własny tytuł/opis Google (_pb_seo_wlasne).
 * Poprawka nazwy: #49 Swing CG = miedziana w czerwone kropki (było „brokatowa”) – BEZ zmiany adresu (decyzja właściciela); kolory.php zaktualizowane.
 * Idempotentne. Uruchomienie: docker compose run --rm -T cli wp eval-file /setup/jednorazowe/iron-wolf-kolory-2026-12-11.php
 */
defined( 'ABSPATH' ) || exit;
$K = json_decode( (string) file_get_contents( __DIR__ . '/iron-wolf-kolory-2026-12-11.json' ), true );
if ( ! $K ) WP_CLI::error( 'Brak pliku z tekstami kolorów.' );

// [ id => [ stara nazwa koloru (żeńska), nowa (żeńska), slug terminu pa_kolor, nowa nazwa atrybutu ] ]
$POPRAWKI = array(
	49 => array( 'miedziana brokatowa', 'miedziana w czerwone kropki', 'cg', 'miedziany w czerwone kropki (CG)' ),
	36 => array( '', '', 'sgr', 'czarno-złoty z czerwonym spodem (SGR)' ),
);

foreach ( $K as $id => $k ) {
	if ( $id === 'zrodla' ) continue;
	$p = wc_get_product( (int) $id );
	if ( ! $p ) { WP_CLI::warning( "brak #$id" ); continue; }
	$opis = $p->get_description();

	if ( isset( $POPRAWKI[ $id ] ) ) {
		[ $stara, $nowa, $tslug, $tnazwa ] = $POPRAWKI[ $id ];
		if ( $stara !== '' && strpos( $p->get_name(), $stara ) !== false ) {
			$nazwa = str_replace( $stara, $nowa, $p->get_name() );
			$p->set_name( $nazwa );
			$opis = str_replace( array( $stara, 'miedziany brokatowy (CG)' ), array( $nowa, 'miedziany w czerwone kropki (CG)' ), $opis );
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
		$poz = strpos( $opis, '<ul>' ); if ( $poz === false ) WP_CLI::log( "  #$id: brak listy zalet – akapit na końcu" );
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
WP_CLI::success( 'Treści kolorów Iron Wolf gotowe.' );
