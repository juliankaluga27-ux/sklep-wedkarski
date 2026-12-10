<?php
// Jednorazowo (2026-12-10): szkic zestawu pod reklamę FB – Larus Snowflake 70SUL + 2 balansówki 7 g + blacha 6 g = 199 zł (próg darmowej dostawy).
if ( wc_get_product_id_by_sku( 'ZES-SNOW-01' ) ) { WP_CLI::log( 'zestaw już jest' ); return; }
$kat = get_term_by( 'slug', 'zestawy-podlodowe', 'product_cat' );
if ( ! $kat ) { $par = get_term_by( 'slug', 'wedkarstwo-podlodowe', 'product_cat' ); $r = wp_insert_term( 'Zestawy na okonia', 'product_cat', array( 'slug' => 'zestawy-podlodowe', 'parent' => $par ? $par->term_id : 0 ) ); $kat = get_term( $r['term_id'], 'product_cat' ); }
$opis = '<h2>Zestaw na okonia spod lodu – wędka Larus Snowflake 70 cm, 2 balansówki i blacha</h2>'
 . '<p>Gotowy komplet na start albo na nowy sezon: <strong>wędka podlodowa Larus Snowflake 70SUL</strong> z czułą, spłaszczoną szczytówką, która działa jak kiwok, oraz trzy sprawdzone przynęty Iron Wolf na okonia – dwie <strong>balansówki 7 g</strong> w różnych kolorach i <strong>blacha podlodowa Salsa 6 g</strong>. Wystarczy dołożyć kołowrotek i żyłkę.</p>'
 . '<ul><li>Wędka 70 cm, jednoczęściowa – wygodna do łowienia na stojąco, nad środkiem przerębla</li>'
 . '<li>Miękka końcówka pokazuje branie w pauzie, zanim poczujesz je w dłoni</li>'
 . '<li>Balansówki Ice Loke i Deep Luster 7 g – turkusowa w pręgi i zielona brokatowa, na zmienne światło</li>'
 . '<li>Blacha Salsa 6 g limonkowo-czerwona – pionowa praca i błysk na opadzie</li>'
 . '<li>Cena zestawu = próg darmowej dostawy: <strong>Paczkomat lub Kurier InPost za 0 zł</strong></li></ul>'
 . '<h3>Jak zacząć łowić tym zestawem?</h3><p>Opuść balansówkę do dna, unieś ją o kilkanaście–kilkadziesiąt centymetrów i podbij krótkim ruchem nadgarstka. Po każdym podbiciu zrób pauzę i obserwuj szczytówkę – okoń najczęściej bierze właśnie wtedy. Gdy brań brak, zmień kolor albo sięgnij po blachę, która pracuje bardziej w pionie. Więcej w poradniku: <a href="/jak-lowic-okonie-spod-lodu/">Jak łowić okonie spod lodu</a>.</p>';
$p = new WC_Product_Simple();
$p->set_name( 'Zestaw na okonia spod lodu – wędka Larus Snowflake 70 cm, 2 balansówki i blacha' );
$p->set_status( 'draft' ); $p->set_sku( 'ZES-SNOW-01' ); $p->set_regular_price( '199.00' );
$p->set_manage_stock( true ); $p->set_stock_quantity( 0 ); $p->set_backorders( 'no' );
$p->set_description( $opis ); $p->set_weight( '0.6' );
$p->set_category_ids( array( (int) $kat->term_id ) );
$p->set_image_id( 641 ); $p->set_gallery_image_ids( array( 502, 513, 491 ) );
$id = $p->save();
update_post_meta( $id, '_pb_zestaw', wp_json_encode( array( '2009000101739' => 1, 'BZ-4492TB' => 1, 'BL-DL07TG' => 1, 'BL-SA06SRY' => 1 ) ) );
update_post_meta( $id, '_pb_paczka', '80x8x8' );
update_post_meta( $id, '_pb_podtytul', 'Wędka Larus Snowflake 70 cm + 2 balansówki 7 g + blacha. Darmowa dostawa.' );
update_post_meta( $id, 'rank_math_title', 'Zestaw podlodowy na okonia: wędka Larus + 3 przynęty | PB Fish' );
update_post_meta( $id, 'rank_math_description', 'Zestaw na okonia spod lodu: wędka Larus Snowflake 70 cm, 2 balansówki Iron Wolf 7 g i blacha Salsa 6 g za 199 zł – z darmową dostawą.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'zestaw podlodowy na okonia' );
pbfish_zestaw_przelicz( $id );
WP_CLI::log( "szkic #$id, stan " . wc_get_product( $id )->get_stock_quantity() . ', podgląd: ' . get_preview_post_link( $id ) );
