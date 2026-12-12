<?php
// Jednorazowo (2026-12-12): nowe wagi z zamówienia Iron Wolf (dostawa ok. 18.12) jako warianty istniejących kart; adres bez zmian,
// cena/stan obecnej wagi bez zmian; nowe wagi: stan 0 + „w drodze” (przedsprzedaż 7 dni). Koszty zakupu – osobno (poza repo).
function pbw_na_warianty( $id, $obecna, $nowe, $nazwa ) {
	$p = wc_get_product( $id ); if ( ! $p || $p->is_type( 'variable' ) ) { WP_CLI::log( "#$id pominięty" ); return; }
	list( $w0, $d0 ) = $obecna;
	$stan = $p->get_stock_quantity(); $cena = $p->get_regular_price(); $sku = $p->get_sku(); $img = $p->get_image_id(); $koszt = $p->get_cogs_value();
	$hist = get_post_meta( $id, '_pb_ceny', true ); $wys = $p->get_weight();
	$p->set_sku( '' ); $p->save();
	wp_set_object_terms( $id, 'variable', 'product_type' );
	$v = new WC_Product_Variable( $id );
	$wagi = array( $w0 ); $dl = array( $d0 ); foreach ( $nowe as $n ) { $wagi[] = $n[1]; $dl[] = $n[2]; }
	$tw = array_map( function ( $x ) { $t = get_term_by( 'name', $x, 'pa_waga' ); if ( ! $t ) { $r = wp_insert_term( $x, 'pa_waga' ); $t = get_term( $r['term_id'] ); } return (int) $t->term_id; }, $wagi );
	$td = array_map( function ( $x ) { $t = get_term_by( 'name', $x, 'pa_dlugosc' ); if ( ! $t ) { $r = wp_insert_term( $x, 'pa_dlugosc' ); $t = get_term( $r['term_id'] ); } return (int) $t->term_id; }, $dl );
	$at = array_map( function ( $a ) { return clone $a; }, $v->get_attributes() ); /* kopie – inaczej WC nie widzi zmiany i nie zapisuje */ $at['pa_waga']->set_options( $tw ); $at['pa_waga']->set_variation( true ); $at['pa_dlugosc']->set_options( $td ); $v->set_attributes( $at );
	$v->set_name( $nazwa ); $v->set_manage_stock( false ); $v->set_stock_quantity( null ); $v->save();
	wp_set_object_terms( $id, $tw, 'pa_waga' ); wp_set_object_terms( $id, $td, 'pa_dlugosc' );
	$lista = array_merge( array( array( $sku, $w0, $d0, $cena, $stan, $koszt, 0 ) ), $nowe );
	foreach ( $lista as list( $s, $w, $d, $c, $st, $k, $drodze ) ) {
		$x = new WC_Product_Variation(); $x->set_parent_id( $id ); $x->set_attributes( array( 'pa_waga' => sanitize_title( $w ) ) );
		$x->set_sku( $s ); $x->set_regular_price( $c ); $x->set_manage_stock( true ); $x->set_stock_quantity( $st ); $x->set_image_id( $img );
		if ( $wys ) $x->set_weight( $wys ); $x->update_meta_data( '_pb_waga', $w ); $x->update_meta_data( '_pb_dlugosc', $d );
		if ( $k ) $x->set_cogs_value( (float) $k );
		if ( $drodze ) { $x->update_meta_data( '_pb_w_drodze', $drodze ); $x->update_meta_data( '_pb_w_drodze_dni', 7 ); $x->set_backorders( 'yes' ); }
		if ( $s === $sku && is_array( $hist ) ) $x->update_meta_data( '_pb_ceny', $hist );
		$xid = $x->save(); WP_CLI::log( "  wariant #$xid $s $w $c zł stan $st" . ( $drodze ? " + w drodze $drodze" : '' ) );
	}
	WC_Product_Variable::sync( $id ); wc_delete_product_transients( $id );
	WP_CLI::log( "#$id → " . get_the_title( $id ) . ' | ' . get_permalink( $id ) );
}
$K = json_decode( (string) @file_get_contents( '/z/koszty-nowe.json' ), true ) ?: array();
pbw_na_warianty( wc_get_product_id_by_sku( 'BL-RC04SG' ), array( '4 g', '38 mm' ),
	array( array( 'BL-RC07SG', '7 g', '48 mm', '24.90', 0, $K['BL-RC07SG'] ?? 0, 5 ) ),
	'Blacha podlodowa Iron Wolf Rock złoto-biała – błystka pionowa na okonia' );
pbw_na_warianty( wc_get_product_id_by_sku( 'BL-DL07PMW' ), array( '7 g', '42 mm' ),
	array( array( 'BL-DL04PMW', '4 g', '33 mm', '19.90', 0, $K['BL-DL04PMW'] ?? 0, 5 ), array( 'BL-DL11PMW', '11 g', '50 mm', '29.90', 0, $K['BL-DL11PMW'] ?? 0, 3 ) ),
	'Balansówka podlodowa Iron Wolf Deep Luster biało-pomarańczowa w cętki – na okonia' );
