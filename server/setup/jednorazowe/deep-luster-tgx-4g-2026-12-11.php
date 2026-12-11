<?php
// Jednorazowo (2026-12-11): Deep Luster czarna z czerwoną głową (#30, prosty 11 g) → produkt z wariantami 4 g / 11 g.
// 5 szt. BL-DL04TGX przyszło w paczce Straideris ponad faktury. Adres produktu BEZ zmian (zasada właściciela).
$id = 30; $p = wc_get_product( $id );
if ( $p->is_type( 'variable' ) ) { WP_CLI::log( 'już z wariantami' ); return; }
$stan11 = (int) $p->get_stock_quantity(); $cena11 = $p->get_regular_price(); $img = $p->get_image_id();
$ceny_hist = get_post_meta( $id, '_pb_ceny', true );
$p->set_sku( '' ); $p->save(); // SKU przechodzi na wariant
wp_set_object_terms( $id, 'variable', 'product_type' );
$v = new WC_Product_Variable( $id );
$t4 = get_term_by( 'name', '4 g', 'pa_waga' ); $t11 = get_term_by( 'name', '11 g', 'pa_waga' );
$d33 = get_term_by( 'name', '33 mm', 'pa_dlugosc' ); $d50 = get_term_by( 'name', '50 mm', 'pa_dlugosc' );
$at = $v->get_attributes();
$at['pa_waga']->set_options( array( (int) $t4->term_id, (int) $t11->term_id ) ); $at['pa_waga']->set_variation( true );
$at['pa_dlugosc']->set_options( array( (int) $d33->term_id, (int) $d50->term_id ) );
$v->set_attributes( $at );
$v->set_name( 'Balansówka podlodowa Iron Wolf Deep Luster czarna z czerwoną głową – na okonia' ); // bez set_slug – adres bez zmian
$v->set_manage_stock( false ); $v->set_stock_quantity( null );
$v->save();
wp_set_object_terms( $id, array( (int) $t4->term_id, (int) $t11->term_id ), 'pa_waga' );
wp_set_object_terms( $id, array( (int) $d33->term_id, (int) $d50->term_id ), 'pa_dlugosc' );
foreach ( array( array( 'BL-DL04TGX', '4-g', '19.90', 5, '4 g', '33 mm' ), array( 'BL-DL11TGX', '11-g', $cena11, $stan11, '11 g', '50 mm' ) ) as list( $sku, $slug, $cena, $stan, $waga, $dl ) ) {
	$w = new WC_Product_Variation(); $w->set_parent_id( $id ); $w->set_attributes( array( 'pa_waga' => $slug ) );
	$w->set_sku( $sku ); $w->set_regular_price( $cena ); $w->set_manage_stock( true ); $w->set_stock_quantity( $stan );
	$w->set_image_id( $img ); $w->set_weight( '0.03' ); $w->update_meta_data( '_pb_waga', $waga ); $w->update_meta_data( '_pb_dlugosc', $dl );
	if ( '11-g' === $slug && is_array( $ceny_hist ) ) $w->update_meta_data( '_pb_ceny', $ceny_hist ); // historia cen (Omnibus)
	$wid = $w->save(); WP_CLI::log( "wariant #$wid $sku $waga $cena zł, stan $stan" );
}
WC_Product_Variable::sync( $id ); wc_delete_product_transients( $id );
update_post_meta( $id, 'rank_math_title', 'Balansówka Iron Wolf Deep Luster czarna, czerwona głowa 4–11 g' );
WP_CLI::log( get_the_title( $id ) . ' | ' . get_permalink( $id ) );
