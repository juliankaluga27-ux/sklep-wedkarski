<?php
/**
 * Plugin Name: PB Fish – łączenie zamówień (jedna dostawa)
 * Description: Lista zamówień → zaznacz 2+ zamówienia tego samego klienta → Działania masowe „Połącz zaznaczone (jedna dostawa)”.
 *   Produkty trafiają do najstarszego zamówienia, pozostałe są anulowane (bez maila do klienta), stan magazynu bez zmian.
 *   Dostawa: tańsza z metod użytych w zamówieniach (Paczkomat tylko, gdy wszystkie produkty się mieszczą); za pobraniem – pobranie;
 *   0 zł, gdy suma produktów brutto ≥ próg darmowej dostawy (Paczkomat/Kurier). Opłacone przelewem → notatka „do zwrotu X zł”.
 * Wersja: 2026-12-04
 */
defined( 'ABSPATH' ) || exit;

function pbfish_scal_koszt( $typ ) { // koszt brutto metody ze strefy wysyłki
	$ids = (array) get_option( 'pbfish_shipping_ids', array() );
	if ( empty( $ids[ $typ ] ) ) return 0;
	$s = get_option( 'woocommerce_flat_rate_' . (int) $ids[ $typ ] . '_settings', array() );
	return round( (float) str_replace( ',', '.', (string) ( $s['cost'] ?? 0 ) ) * 1.23, 2 );
}
function pbfish_scal_dlugi( $product ) { // wędka niemieszcząca się w Paczkomacie (bok > 64 cm)
	if ( ! $product ) return false;
	$pid = $product->get_parent_id() ?: $product->get_id();
	return (bool) preg_match( '/^(\d+)x/', (string) get_post_meta( $pid, '_pb_paczka', true ), $m ) && (int) $m[1] > 64;
}

/**
 * Łączy zamówienia. Zwraca array( 'ok' => bool, 'msg' => string ).
 */
function pbfish_scal_zamowienia( array $ids ) {
	$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
	if ( count( $ids ) < 2 ) return array( 'ok' => false, 'msg' => 'Zaznacz co najmniej dwa zamówienia.' );
	sort( $ids ); // najstarsze (najniższy numer) = zamówienie docelowe
	$zam = array_map( 'wc_get_order', $ids );
	$kto = array(); $plat = array(); $oplac = array(); $typy = array();
	foreach ( $zam as $o ) {
		if ( ! $o ) return array( 'ok' => false, 'msg' => 'Nie znaleziono jednego z zamówień.' );
		$n = '#' . $o->get_id();
		if ( ! $o->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) return array( 'ok' => false, 'msg' => "$n ma status „" . wc_get_order_status_name( $o->get_status() ) . '” – łączymy tylko niewysłane zamówienia.' );
		$m = $o->get_meta( 'alsendo_connect_wc_order' );
		if ( ! empty( $m['package_send'] ) || $o->get_meta( '_pb_nr_nadania' ) ) return array( 'ok' => false, 'msg' => "$n ma już nadaną przesyłkę – nie można połączyć." );
		if ( $o->get_coupon_codes() ) return array( 'ok' => false, 'msg' => "$n ma kupon rabatowy – takie zamówienia połącz ręcznie (napisz do Claude’a)." );
		$kto[]   = strtolower( trim( $o->get_billing_email() ) ) ?: preg_replace( '/\D/', '', $o->get_billing_phone() );
		$plat[]  = $o->get_payment_method();
		$oplac[] = 'cod' !== $o->get_payment_method() && $o->is_paid();
		list( $typ ) = pbfish_dostawa_obecna( $o );
		$typy[]  = $typ;
	}
	if ( count( array_unique( $kto ) ) > 1 ) return array( 'ok' => false, 'msg' => 'Zamówienia mają różne adresy e-mail/telefony – to chyba różni klienci. Nic nie zmieniono.' );
	if ( count( array_unique( $plat ) ) > 1 ) return array( 'ok' => false, 'msg' => 'Zamówienia mają różne formy płatności (np. przelew i pobranie) – połącz ręcznie (napisz do Claude’a).' );
	if ( count( array_unique( $oplac ) ) > 1 ) return array( 'ok' => false, 'msg' => 'Jedno zamówienie jest opłacone, a drugie nie – najpierw ustal płatność, potem połącz.' );

	$cel = $zam[0]; $reszta = array_slice( $zam, 1 );
	$przed = array_sum( array_map( fn( $o ) => (float) $o->get_total(), $zam ) );

	// 1. Produkty i opłaty → zamówienie docelowe (stan: zdjęty raz – w docelowym; anulowanie źródła oddaje swoje sztuki)
	foreach ( $reszta as $o ) {
		foreach ( $o->get_items() as $it ) {
			$p = $it->get_product();
			$nowy = new WC_Order_Item_Product();
			$nowy->set_props( array( 'product' => $p, 'quantity' => $it->get_quantity(), 'subtotal' => $it->get_subtotal(), 'total' => $it->get_total(), 'tax_class' => $it->get_tax_class() ) );
			$nowy->set_name( $it->get_name() );
			$nowy->set_taxes( $it->get_taxes() );
			foreach ( $it->get_meta_data() as $md ) { $d = $md->get_data(); if ( '_reduced_stock' !== $d['key'] ) $nowy->add_meta_data( $d['key'], $d['value'] ); }
			$zdjete = (int) $it->get_meta( '_reduced_stock' );
			if ( $zdjete && $p && $p->managing_stock() ) { wc_update_product_stock( $p, $zdjete, 'decrease' ); $nowy->add_meta_data( '_reduced_stock', $zdjete, true ); }
			$cel->add_item( $nowy );
		}
		foreach ( $o->get_items( 'fee' ) as $f ) { $nf = new WC_Order_Item_Fee(); $nf->set_props( array( 'name' => $f->get_name(), 'total' => $f->get_total(), 'tax_class' => $f->get_tax_class() ) ); $nf->set_taxes( $f->get_taxes() ); $cel->add_item( $nf ); }
	}
	$cel->save();

	// 2. Dostawa: pobranie → pobranie; inaczej tańsza z użytych (Paczkomat tylko, gdy wszystko się mieści)
	$dlugi = false; $produkty = 0;
	foreach ( $cel->get_items() as $it ) { $dlugi = $dlugi || pbfish_scal_dlugi( $it->get_product() ); $produkty += (float) $it->get_total() + (float) $it->get_total_tax(); }
	if ( in_array( 'pobranie', $typy, true ) || 'cod' === $plat[0] ) $typ = 'pobranie';
	else {
		$moz = array_values( array_unique( array_filter( $typy, fn( $t ) => in_array( $t, array( 'paczkomat', 'kurier' ), true ) ) ) );
		if ( $dlugi ) $moz = array_values( array_diff( $moz, array( 'paczkomat' ) ) ) ?: array( 'kurier' );
		if ( in_array( 'odbior', $typy, true ) && ! $moz ) $typ = 'odbior';
		else { usort( $moz, fn( $a, $b ) => pbfish_scal_koszt( $a ) <=> pbfish_scal_koszt( $b ) ); $typ = $moz[0] ?? 'kurier'; }
	}
	$prog  = (float) get_option( 'pbfish_darmowa_od', 199 );
	$koszt = 'odbior' === $typ ? 0 : ( ( 'pobranie' !== $typ && $produkty >= $prog ) ? 0 : pbfish_scal_koszt( $typ ) );
	// punkt Paczkomatu i adres – z zamówienia, które miało Paczkomat
	if ( 'paczkomat' === $typ && ! $cel->get_meta( 'apaczka_delivery_point' ) ) {
		foreach ( $reszta as $o ) if ( $o->get_meta( 'apaczka_delivery_point' ) ) {
			$cel->update_meta_data( 'apaczka_delivery_point', $o->get_meta( 'apaczka_delivery_point' ) );
			if ( $o->get_meta( '_pb_paczkomat' ) ) $cel->update_meta_data( '_pb_paczkomat', $o->get_meta( '_pb_paczkomat' ) );
			foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'country', 'phone' ) as $f ) $cel->{"set_shipping_$f"}( $o->{"get_shipping_$f"}() );
			break;
		}
	}
	if ( in_array( $typ, array( 'kurier', 'pobranie' ), true ) && $cel->get_meta( 'apaczka_delivery_point' ) ) {
		// kurier zamiast Paczkomatu: adres z zamówienia kurierskiego (albo dane płatnika)
		$zrodlo = null; foreach ( $reszta as $o ) { list( $t ) = pbfish_dostawa_obecna( $o ); if ( in_array( $t, array( 'kurier', 'pobranie' ), true ) ) { $zrodlo = $o; break; } }
		foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'country' ) as $f ) $cel->{"set_shipping_$f"}( $zrodlo ? $zrodlo->{"get_shipping_$f"}() : $cel->{"get_billing_$f"}() );
		$cel->delete_meta_data( 'apaczka_delivery_point' ); $cel->delete_meta_data( 'alsendo_connect_delivery_point' ); $cel->delete_meta_data( '_pb_paczkomat' );
	}
	foreach ( $cel->get_items( 'shipping' ) as $sid => $s ) $cel->remove_item( $sid );
	$sh  = new WC_Order_Item_Shipping();
	$idw = (array) get_option( 'pbfish_shipping_ids', array() );
	if ( isset( $idw[ $typ ] ) ) { $mt = WC_Shipping_Zones::get_shipping_method( (int) $idw[ $typ ] ); $sh->set_method_id( 'flat_rate' ); $sh->set_instance_id( (int) $idw[ $typ ] ); $sh->set_method_title( $mt ? $mt->get_title() : $typ ); }
	else { $sh->set_method_id( 'pb_reczna' ); $sh->set_method_title( 'Odbiór osobisty' ); }
	$sh->set_total( $koszt > 0 ? round( $koszt / 1.23, 4 ) : 0 );
	$cel->add_item( $sh );
	$cel->calculate_totals( true );

	// 3. Notatki, Apaczka, anulowanie pozostałych (bez maili)
	$nry = implode( ', ', array_map( fn( $o ) => '#' . $o->get_id(), $reszta ) );
	$po  = (float) $cel->get_total();
	$zwrot = $oplac[0] ? round( $przed - $po, 2 ) : 0;
	$cel->update_meta_data( '_pb_scalone', implode( ',', array_map( fn( $o ) => $o->get_id(), $reszta ) ) );
	$cel->add_order_note( 'Połączono z ' . $nry . ' (jedna dostawa): ' . $sh->get_method_title() . ' ' . wc_format_localized_price( $koszt ) . ' zł. Razem ' . wc_format_localized_price( $po ) . ' zł.' . ( $zwrot > 0 ? ' DO ZWROTU KLIENTOWI: ' . wc_format_localized_price( $zwrot ) . ' zł (nadpłata – zamówienia były opłacone).' : '' ) );
	$cel->delete_meta_data( 'alsendo_connect_wc_order' );
	$cel->save();
	if ( 'odbior' !== $typ && function_exists( 'pbfish_zam_apaczka' ) ) pbfish_zam_apaczka( $cel->get_id() );
	add_filter( 'woocommerce_email_enabled_customer_cancelled_order', '__return_false' );
	add_filter( 'woocommerce_email_enabled_cancelled_order', '__return_false' );
	foreach ( $reszta as $o ) { $o->add_order_note( 'Połączone z zamówieniem #' . $cel->get_id() . ' (jedna dostawa) – anulowane, produkty przeniesione.' ); $o->update_meta_data( '_pb_scalone_do', $cel->get_id() ); $o->save(); $o->update_status( 'cancelled' ); }

	$msg = 'Połączono ' . $nry . ' → #' . $cel->get_id() . '. Dostawa: ' . $sh->get_method_title() . ' ' . wc_format_localized_price( $koszt ) . ' zł. Razem: ' . wc_format_localized_price( $po ) . ' zł (było ' . wc_format_localized_price( $przed ) . ' zł).';
	if ( $zwrot > 0 ) $msg .= ' Zamówienia były opłacone – DO ZWROTU KLIENTOWI ' . wc_format_localized_price( $zwrot ) . ' zł.';
	return array( 'ok' => true, 'msg' => $msg, 'id' => $cel->get_id() );
}

// ---------- Akcja masowa na liście zamówień ----------
foreach ( array( 'bulk_actions-woocommerce_page_wc-orders', 'bulk_actions-edit-shop_order' ) as $h ) {
	add_filter( $h, function ( $a ) { $a['pb_scal'] = 'Połącz zaznaczone (jedna dostawa)'; return $a; } );
}
foreach ( array( 'handle_bulk_actions-woocommerce_page_wc-orders', 'handle_bulk_actions-edit-shop_order' ) as $h ) {
	add_filter( $h, function ( $redirect, $action, $ids ) {
		if ( 'pb_scal' !== $action ) return $redirect;
		$w = pbfish_scal_zamowienia( (array) $ids );
		set_transient( 'pb_scal_' . get_current_user_id(), $w, 120 );
		return add_query_arg( 'pb_scal', 1, $redirect );
	}, 10, 3 );
}
add_action( 'admin_notices', function () {
	if ( empty( $_GET['pb_scal'] ) ) return;
	$w = get_transient( 'pb_scal_' . get_current_user_id() );
	if ( ! $w ) return;
	delete_transient( 'pb_scal_' . get_current_user_id() );
	echo '<div class="notice notice-' . ( $w['ok'] ? 'success' : 'error' ) . ' is-dismissible"><p><b>Łączenie zamówień:</b> ' . esc_html( $w['msg'] ) . '</p></div>';
} );
