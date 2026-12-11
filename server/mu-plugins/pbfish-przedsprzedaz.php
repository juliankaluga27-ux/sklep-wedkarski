<?php
/**
 * Plugin Name: PB Fish – przedsprzedaż (czas wysyłki produktu)
 * Description: Pole „Czas wysyłki” w edycji produktu (Dane produktu → Magazyn): 24 h (domyślnie) albo przedsprzedaż – wysyłka do N dni.
 *              Przedsprzedaż: komunikat na karcie produktu, w koszyku i zamówieniu (meta pozycji „Wysyłka”, widoczna w mailach i panelu),
 *              tekst maili o czasie wysyłki, handlingTime w danych Google. Po przyjeździe towaru: ustaw „24 h”. Wersja 2026-12-07.
 */
defined( 'ABSPATH' ) || exit;

/** Dni przedsprzedaży produktu (wariant → rodzic); 0 = zwykła wysyłka 24 h. */
function pbfish_przed_dni( $p ) {
	if ( is_numeric( $p ) ) $p = wc_get_product( $p );
	if ( ! $p instanceof WC_Product ) return 0;
	$id = $p->is_type( 'variation' ) ? $p->get_parent_id() : $p->get_id();
	return max( 0, (int) get_post_meta( $id, '_pb_wysylka_dni', true ) );
}
function pbfish_przed_tekst( $dni ) { return 'Przedsprzedaż – wysyłka do ' . (int) $dni . ' dni'; }

/** Najdłuższa przedsprzedaż w zamówieniu (z meta pozycji zapisanej przy zakupie). */
function pbfish_przed_zamowienie( $order ) {
	$max = 0;
	if ( $order instanceof WC_Order ) foreach ( $order->get_items() as $it ) $max = max( $max, (int) $it->get_meta( '_pb_wysylka_dni' ) );
	return $max;
}

// ---------- Panel: pole w zakładce Magazyn ----------
add_action( 'woocommerce_product_options_stock_status', function () {
	woocommerce_wp_select( array( 'id' => '_pb_wysylka_dni', 'label' => 'Czas wysyłki',
		'options' => array( '' => 'Wysyłka w 24 h (towar na miejscu)', '3' => 'Przedsprzedaż – do 3 dni', '6' => 'Przedsprzedaż – do 6 dni', '10' => 'Przedsprzedaż – do 10 dni', '14' => 'Przedsprzedaż – do 14 dni' ),
		'desc_tip' => true, 'description' => 'Przedsprzedaż: klient widzi czas wysyłki na karcie, w koszyku i w mailu. Gdy towar dojdzie – ustaw „24 h”.' ) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $p ) {
	if ( isset( $_POST['_pb_wysylka_dni'] ) ) {
		$d = (int) $_POST['_pb_wysylka_dni'];
		$d ? $p->update_meta_data( '_pb_wysylka_dni', $d ) : $p->delete_meta_data( '_pb_wysylka_dni' );
	}
} );
// lista produktów w panelu: oznaczenie przy stanie
add_filter( 'woocommerce_admin_stock_html', function ( $html, $p ) {
	$d = pbfish_przed_dni( $p );
	return $d ? $html . '<br><span style="color:#e07a1f;font-weight:600">Przedsprzedaż ' . $d . ' dni</span>' : $html;
}, 10, 2 );

// ---------- Koszyk / zamówienie ----------
add_filter( 'woocommerce_get_item_data', function ( $data, $item ) {
	$d = pbfish_przed_dni( $item['data'] ?? null );
	if ( $d ) $data[] = array( 'key' => 'Wysyłka', 'value' => 'przedsprzedaż – do ' . $d . ' dni', 'display' => 'przedsprzedaż – do ' . $d . ' dni' );
	return $data;
}, 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	$d = pbfish_przed_dni( $values['data'] ?? null );
	if ( $d ) { $item->add_meta_data( 'Wysyłka', 'przedsprzedaż – do ' . $d . ' dni', true ); $item->add_meta_data( '_pb_wysylka_dni', $d, true ); }
}, 10, 3 );

// ---------- Dane Google: czas przygotowania wysyłki ----------
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return $data;
	$d = pbfish_przed_dni( get_queried_object_id() );
	if ( ! $d ) return $data;
	$fix = function ( &$n ) use ( &$fix, $d ) {
		if ( ! is_array( $n ) ) return;
		if ( isset( $n['handlingTime']['maxValue'] ) ) $n['handlingTime']['maxValue'] = $d;
		// dostępność zgodna z feedem Google (preorder) – 2026-12-11
		if ( isset( $n['availability'] ) && false !== stripos( (string) $n['availability'], 'InStock' ) ) $n['availability'] = 'https://schema.org/PreOrder';
		foreach ( $n as &$c ) $fix( $c );
	};
	$fix( $data );
	return $data;
}, 1000 );

// ---------- Styl komunikatu na karcie ----------
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return; ?>
<style>.pb-stock.pre { color:#e07a1f; font-weight:600; }</style>
<?php } );

// ---------- Lista produktów: produkt z wariantami nie ma własnego SKU – pokaż kody wariantów (2026-12-07) ----------
add_action( 'manage_product_posts_custom_column', function ( $kol, $id ) {
	if ( 'sku' !== $kol ) return;
	$p = wc_get_product( $id );
	if ( ! $p || ! $p->is_type( 'variable' ) || $p->get_sku() ) return;
	$k = array();
	foreach ( $p->get_children() as $c ) { $v = wc_get_product( $c ); if ( $v && $v->get_sku() ) $k[] = esc_html( $v->get_sku() ) . ( $v->get_meta( '_pb_waga' ) ? ' <small>(' . esc_html( $v->get_meta( '_pb_waga' ) ) . ')</small>' : '' ); }
	if ( $k ) echo '<div style="font-size:12px;line-height:1.5;color:#2b3a42">' . implode( '<br>', $k ) . '</div>';
}, 20, 2 );

// ---------- Edycja produktu: podsumowanie w zwiniętym wierszu wariantu – kod, cena, koszt, marża, stan (2026-12-11) ----------
add_action( 'woocommerce_variation_header', function ( $variation ) {
	$v = wc_get_product( $variation->ID ); if ( ! $v ) return;
	$cena = (float) $v->get_price(); $koszt = method_exists( $v, 'get_cogs_value' ) ? (float) $v->get_cogs_value() : 0;
	$m = ( $cena > 0 && $koszt > 0 ) ? round( 100 * ( 1 - $koszt / $cena ) ) : null;
	echo '<span class="pb-war-info"><b>' . esc_html( $v->get_sku() ?: '—' ) . '</b> · cena ' . ( $cena ? wc_price( $cena ) : '—' )
		. ' · koszt ' . ( $koszt ? wc_price( $koszt ) : '<span style="color:#b11d1d">brak</span>' )
		. ( null !== $m ? ' · marża <b>' . $m . '%</b>' : '' )
		. ' · stan <b>' . ( $v->managing_stock() ? (int) $v->get_stock_quantity() : '—' ) . '</b></span>';
} );
add_action( 'admin_head', function () { echo '<style>.pb-war-info{display:inline-block;margin-left:14px;font-size:13px;color:#2b3a42;vertical-align:middle}.pb-war-info .amount{font-weight:600}</style>'; } );
