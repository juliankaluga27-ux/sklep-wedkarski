<?php
// Jednorazowo (2026-12-10): 4 kolejne zestawy pod reklamę (szkice, po 199 zł = próg darmowej dostawy). Idempotentne po SKU.
$kat = get_term_by( 'slug', 'zestawy-podlodowe', 'product_cat' );
$Z = array(
 array( 'ZES-SPOTC-01', 'Zestaw na balansówki – wędka Iron Wolf S-Spot-C 60 cm i 2 balansówki 11–12 g',
   'Wędka S-Spot-C 60 cm + balansówki Ice Loke 12 g i Deep Luster 11 g. Darmowa dostawa.',
   array( 'MEZ-SSPOT24C-MF' => 1, 'BZ-4593TN' => 1, 'BL-DL11TGX' => 1 ),
   'Komplet do łowienia okoni na balansówki z większych głębokości: sztywniejsza, czuła <strong>wędka Iron Wolf S-Spot-C 60 cm</strong> z blankiem Hi-Carbon i dwie cięższe <strong>balansówki – Ice Loke 12 g</strong> (srebrna w pręgi) i <strong>Deep Luster 11 g</strong> (czarna z czerwoną głową). Cięższa balansówka szybciej schodzi do dna i zatacza szerszy łuk, a krótka, sztywna wędka pozwala nią pewnie pracować i zacinać.',
   'Zestaw na balansówki: wędka S-Spot-C + 2 balansówki | PB Fish', 'Zestaw na okonia: wędka Iron Wolf S-Spot-C 60 cm i balansówki Ice Loke 12 g oraz Deep Luster 11 g za 199 zł – z darmową dostawą.' ),
 array( 'ZES-XUL-01', 'Zestaw na blachy – wędka Larus Snowflake 70XUL i 4 blachy podlodowe',
   'Wędka Larus Snowflake 70XUL + 4 blachy Iron Wolf 6–7 g. Darmowa dostawa.',
   array( '2009000101746' => 1, 'BL-TA07SR' => 1, 'BL-SW07CR' => 1, 'BL-RC07SGR' => 1, 'BL-SA06SR' => 1 ),
   'Komplet do łowienia okoni na blachy podlodowe: delikatna <strong>wędka Larus Snowflake 70XUL</strong> z miękką szczytówką, która pokazuje każde zatrzymanie opadu, i <strong>cztery blachy Iron Wolf 6–7 g</strong> o różnych kształtach i kolorach – Tango, Swing, Rock i Salsa. Wąska blacha schodzi szybko, szersza wolniej „trzepocze” na opadzie, więc łatwo sprawdzisz, co danego dnia działa najlepiej.',
   'Zestaw na blachy: wędka Larus Snowflake + 4 blachy | PB Fish', 'Zestaw na okonia: wędka Larus Snowflake 70XUL i 4 blachy podlodowe Iron Wolf (Tango, Swing, Rock, Salsa) za 199 zł – z darmową dostawą.' ),
 array( 'ZES-ICEBEE-01', 'Zestaw na lekkie blaszki – wędka Larus Ice Bee 60 cm i 2 blachy podlodowe',
   'Wędka Larus Ice Bee 60UL + 2 blachy Iron Wolf 6 g. Darmowa dostawa.',
   array( '2009000101760' => 1, 'BL-SW07SB' => 1, 'BL-SA06SB' => 1 ),
   'Komplet do lekkich blaszek: krótka <strong>wędka Larus Ice Bee 60UL</strong> do przynęt 2–9 g i dwie <strong>blachy Iron Wolf 6 g</strong> w kolorze niebiesko-różowym – Swing i Salsa. Wędka mieści się w Paczkomacie, a 60 cm długości ułatwia łowienie na siedząco, blisko przerębla.',
   'Zestaw na blaszki: wędka Larus Ice Bee + 2 blachy | PB Fish', 'Zestaw na okonia: wędka Larus Ice Bee 60UL (2–9 g) i 2 blachy Iron Wolf 6 g za 199 zł – z darmową dostawą.' ),
 array( 'ZES-MULTI-01', 'Zestaw uniwersalny – wędka Iron Wolf Multi Ice Hard 75 cm, cykada VIB i balansówka',
   'Wędka Multi Ice Hard z 2 szczytówkami + cykada VIB 13 g + balansówka 12 g. Darmowa dostawa.',
   array( 'MEZ-MUL75H' => 1, 'VIB-063H' => 1, 'BZ-4593NA' => 1 ),
   'Uniwersalny komplet na dużego okonia: <strong>wędka Iron Wolf Multi Ice Hard 75 cm z dwiema szczytówkami</strong> o różnej sztywności, <strong>cykada VIB Deep Master 13 g</strong> (niebiesko-złota UV) i <strong>balansówka Ice Loke 12 g</strong> (srebrno-niebieska). Sztywniejsza szczytówka przenosi wibrację cykady, a delikatniejsza lepiej pokazuje pracę balansówki.',
   'Zestaw uniwersalny: wędka Multi Ice Hard + cykada + balansówka | PB Fish', 'Zestaw na okonia: wędka Iron Wolf Multi Ice Hard 75 cm, cykada VIB 13 g i balansówka Ice Loke 12 g za 199 zł – z darmową dostawą.' ),
);
foreach ( $Z as list( $sku, $nazwa, $podt, $skl, $intro, $st, $sd ) ) {
	if ( wc_get_product_id_by_sku( $sku ) ) { WP_CLI::log( "jest: $sku" ); continue; }
	$imgs = array(); $paczka = '50x8x8';
	foreach ( array_keys( $skl ) as $s ) {
		$i = wc_get_product( wc_get_product_id_by_sku( $s ) ); $par = $i->is_type( 'variation' ) ? wc_get_product( $i->get_parent_id() ) : $i;
		$imgs[] = $i->get_image_id() ?: $par->get_image_id();
		if ( has_term( 'wedki-podlodowe', 'product_cat', $par->get_id() ) && $par->get_meta( '_pb_paczka' ) ) $paczka = $par->get_meta( '_pb_paczka' );
	}
	$opis = '<h2>' . esc_html( $nazwa ) . '</h2><p>' . $intro . ' Wystarczy dołożyć kołowrotek i żyłkę.</p>'
		. '<p>Cena zestawu to próg darmowej dostawy – <strong>Paczkomat lub Kurier InPost za 0 zł</strong>' . ( (int) $paczka > 64 ? ' (wędka jedzie Kurierem InPost)' : '' ) . '.</p>'
		. '<h3>Jak zacząć?</h3><p>Opuść przynętę do dna, unieś ją o kilkanaście–kilkadziesiąt centymetrów i podbij krótkim ruchem nadgarstka. Po każdym podbiciu zrób pauzę i obserwuj szczytówkę – okoń najczęściej bierze właśnie wtedy. Więcej w poradniku: <a href="/jak-lowic-okonie-spod-lodu/">Jak łowić okonie spod lodu</a>.</p>';
	$p = new WC_Product_Simple();
	$p->set_name( $nazwa ); $p->set_status( 'draft' ); $p->set_sku( $sku ); $p->set_regular_price( '199.00' );
	$p->set_manage_stock( true ); $p->set_stock_quantity( 0 ); $p->set_backorders( 'no' );
	$p->set_description( $opis ); $p->set_weight( '0.6' ); $p->set_category_ids( array( (int) $kat->term_id ) );
	$p->set_image_id( array_shift( $imgs ) ); $p->set_gallery_image_ids( $imgs );
	$id = $p->save();
	update_post_meta( $id, '_pb_zestaw', wp_json_encode( $skl ) );
	update_post_meta( $id, '_pb_paczka', $paczka );
	update_post_meta( $id, '_pb_podtytul', $podt );
	update_post_meta( $id, 'rank_math_title', $st ); update_post_meta( $id, 'rank_math_description', $sd );
	update_post_meta( $id, 'rank_math_focus_keyword', 'zestaw podlodowy na okonia' );
	pbfish_zestaw_przelicz( $id );
	$suma = 0; foreach ( $skl as $s => $q ) $suma += (float) wc_get_product( wc_get_product_id_by_sku( $s ) )->get_price() * $q;
	WP_CLI::log( sprintf( '#%d %s | osobno %.2f → 199 | stan %d | paczka %s', $id, $sku, $suma, wc_get_product( $id )->get_stock_quantity(), $paczka ) );
}
