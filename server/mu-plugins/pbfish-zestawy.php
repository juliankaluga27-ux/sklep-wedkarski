<?php
/**
 * Plugin Name: PB Fish – zestawy (kilka produktów w jednej cenie)
 * Description: Produkt prosty z meta _pb_zestaw = {"SKU": ilość, …}. Stan zestawu = ile kompletów da się złożyć ze stanów składników
 *              (przeliczany przy każdej zmianie stanu składnika). Sprzedaż zestawu zdejmuje stan składników, anulowanie/zwrot go oddaje.
 *              Na karcie: lista składników z linkami i oszczędnością względem zakupu osobno (bez przekreślonej ceny – Omnibus).
 *              Feed Allegro pomija zestawy (narzędzie Allegro synchronizuje stany po SKU składników). Wersja 2026-12-10.
 */
defined( 'ABSPATH' ) || exit;

/** Składniki zestawu: [ [WC_Product, ilość], … ] albo [] gdy to nie zestaw. */
function pbfish_zestaw_skladniki( $p ) {
	if ( is_numeric( $p ) ) $p = wc_get_product( $p );
	if ( ! $p instanceof WC_Product ) return array();
	$z = json_decode( (string) get_post_meta( $p->get_id(), '_pb_zestaw', true ), true );
	if ( ! is_array( $z ) ) return array();
	$out = array();
	foreach ( $z as $sku => $ile ) {
		$id = wc_get_product_id_by_sku( $sku );
		if ( $id && ( $s = wc_get_product( $id ) ) ) $out[] = array( $s, max( 1, (int) $ile ) );
	}
	return $out;
}

/** Przelicz stan zestawu z dostępnych składników. */
function pbfish_zestaw_przelicz( $zestaw_id ) {
	$sk = pbfish_zestaw_skladniki( $zestaw_id );
	if ( ! $sk ) return;
	$min = PHP_INT_MAX;
	foreach ( $sk as list( $s, $ile ) ) $min = min( $min, $s->managing_stock() ? (int) floor( max( 0, (int) $s->get_stock_quantity() ) / $ile ) : 999 );
	$z = wc_get_product( $zestaw_id );
	if ( $z && (int) $z->get_stock_quantity() !== $min ) {
		$z->set_manage_stock( true );
		$z->set_stock_quantity( $min );
		$z->set_stock_status( $min > 0 ? 'instock' : 'outofstock' );
		$z->save();
	}
}
/** Zestawy zawierające dany SKU. */
function pbfish_zestawy_z_sku( $sku ) {
	if ( ! $sku ) return array();
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_pb_zestaw' AND meta_value LIKE %s", '%' . $wpdb->esc_like( '"' . $sku . '"' ) . '%' ) ) );
}
// zmiana stanu składnika → przelicz zestawy
$pbfish_zestaw_po_zmianie = function ( $p ) {
	static $w = false; if ( $w ) return; $w = true;
	if ( $p instanceof WC_Product ) foreach ( pbfish_zestawy_z_sku( $p->get_sku() ) as $zid ) pbfish_zestaw_przelicz( $zid );
	$w = false;
};
add_action( 'woocommerce_product_set_stock', $pbfish_zestaw_po_zmianie );
add_action( 'woocommerce_variation_set_stock', $pbfish_zestaw_po_zmianie );

// sprzedaż zestawu → zdejmij składniki; anulowanie/zwrot → oddaj
add_action( 'woocommerce_reduce_order_item_stock', function ( $item, $change, $order ) {
	$sk = pbfish_zestaw_skladniki( $item->get_product_id() ); if ( ! $sk ) return;
	$q = (int) $item->get_quantity(); $opis = array();
	foreach ( $sk as list( $s, $ile ) ) { $n = wc_update_product_stock( $s, $ile * $q, 'decrease' ); $opis[] = $s->get_sku() . ' −' . ( $ile * $q ) . ' (' . $n . ')'; }
	$item->update_meta_data( '_pb_zestaw_zdjety', 1 ); $item->save();
	$order->add_order_note( 'Zestaw „' . $item->get_name() . '” – zdjęto składniki: ' . implode( ', ', $opis ) );
}, 10, 3 );
add_action( 'woocommerce_restore_order_item_stock', function ( $item, $new, $old, $order ) {
	if ( ! $item->get_meta( '_pb_zestaw_zdjety' ) ) return;
	$sk = pbfish_zestaw_skladniki( $item->get_product_id() ); if ( ! $sk ) return;
	$q = (int) $item->get_quantity(); $opis = array();
	foreach ( $sk as list( $s, $ile ) ) { $n = wc_update_product_stock( $s, $ile * $q, 'increase' ); $opis[] = $s->get_sku() . ' +' . ( $ile * $q ) . ' (' . $n . ')'; }
	$item->delete_meta_data( '_pb_zestaw_zdjety' ); $item->save();
	$order->add_order_note( 'Zestaw „' . $item->get_name() . '” – oddano składniki: ' . implode( ', ', $opis ) );
}, 10, 4 );

// karta produktu: co jest w zestawie + oszczędność (nad opisem)
add_filter( 'the_content', function ( $html ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! in_the_loop() ) return $html;
	global $product; $sk = $product instanceof WC_Product ? pbfish_zestaw_skladniki( $product ) : array();
	if ( ! $sk ) return $html;
	$suma = 0; $li = '';
	foreach ( $sk as list( $s, $ile ) ) {
		$cena = (float) wc_get_price_to_display( $s ); $suma += $cena * $ile;
		$nazwa = preg_split( '/\s+[–-]\s+/u', $s->get_name(), 2 )[0] . ( $s->is_type( 'variation' ) ? ' ' . $s->get_meta( '_pb_waga' ) : '' );
		$li .= '<li><a href="' . esc_url( $s->get_permalink() ) . '">' . esc_html( $nazwa ) . '</a>' . ( $ile > 1 ? ' × ' . $ile : '' ) . ' <span>' . wc_price( $cena ) . '</span></li>';
	}
	$zest = (float) wc_get_price_to_display( $product );
	$osz  = $suma - $zest;
	return '<div class="pb-zestaw"><h3>W zestawie</h3><ul>' . $li . '</ul><p>Kupując osobno: <strong>' . wc_price( $suma ) . '</strong>'
		. ( $osz > 0.5 ? ' · w zestawie oszczędzasz <strong class="pb-zestaw-osz">' . wc_price( $osz ) . '</strong>' : '' )
		. ( $zest >= (float) get_option( 'pbfish_darmowa_od', 199 ) ? ' i masz <strong>darmową dostawę</strong> 🚚' : '' ) . '</p></div>' . $html;
}, 8 );
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! pbfish_zestaw_skladniki( get_queried_object_id() ) ) return; ?>
<style>.pb-zestaw{max-width:640px;margin:0 0 24px;padding:14px 16px;border:1px solid #f1d2b3;border-radius:10px;background:#fff8f1}.pb-zestaw h3{margin:0 0 8px;font-size:17px}.pb-zestaw ul{margin:0 0 8px;padding-left:18px}.pb-zestaw li{margin:3px 0}.pb-zestaw li span{color:#5d6f78;font-size:14px}.pb-zestaw p{margin:0}.pb-zestaw-osz{color:#e07a1f}</style>
<?php } );
