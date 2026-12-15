<?php
/**
 * Plugin Name: PB Fish – treści maili do klientów
 * Description: Tematy i teksty maili zależne od płatności (przelew / Przelewy24 / pobranie) oraz przycisk „Opłać zamówienie”
 *              (gdy włączone Przelewy24). Wersja: 2026-12-04.
 *
 * Zasada: przelew i P24 → po zamówieniu „Otrzymaliśmy… oczekujemy na zaksięgowanie” (wstrzymane), po wpłacie „przyjęte do
 * realizacji”. Pobranie → jeden mail od razu: „Otrzymaliśmy… zabieramy się za pakowanie” (bez „otrzymaliśmy płatność”).
 */
defined( 'ABSPATH' ) || exit;

function pbfish_mail_cod( $order ) { return $order instanceof WC_Order && 'cod' === $order->get_payment_method(); }

// ---------- Tematy i nagłówki ----------
add_filter( 'woocommerce_email_subject_customer_on_hold_order', function ( $s, $order ) {
	return $order instanceof WC_Order ? 'Otrzymaliśmy twoje zamówienie nr ' . $order->get_order_number() . ' - PB Fish' : $s;
}, 20, 2 );
add_filter( 'woocommerce_email_subject_customer_processing_order', function ( $s, $order ) {
	if ( ! $order instanceof WC_Order ) return $s;
	return pbfish_mail_cod( $order )
		? 'Otrzymaliśmy twoje zamówienie nr ' . $order->get_order_number() . ' - PB Fish'
		: 'Zamówienie nr ' . $order->get_order_number() . ' przyjęte do realizacji - PB Fish';
}, 20, 2 );
add_filter( 'woocommerce_email_heading_customer_on_hold_order', fn( $h ) => 'Dziękujemy za zamówienie', 20 );
add_filter( 'woocommerce_email_heading_customer_processing_order', function ( $h, $order ) {
	return pbfish_mail_cod( $order ) ? 'Dziękujemy za zamówienie' : 'Zamówienie przyjęte do realizacji';
}, 20, 2 );

// ---------- Teksty wstępu (zależnie od maila i formy płatności) ----------
$GLOBALS['pbfish_mail'] = null; // [id maila, zamówienie] – ustawiane przy nagłówku maila
add_action( 'woocommerce_email_header', function ( $heading, $email = null ) {
	$GLOBALS['pbfish_mail'] = ( $email && isset( $email->id ) ) ? array( $email->id, $email->object ?? null ) : null;
}, 1, 2 );
add_action( 'woocommerce_email_footer', function () { $GLOBALS['pbfish_mail'] = null; }, 99 );

add_filter( 'gettext_woocommerce', function ( $t, $orig ) {
	$m = $GLOBALS['pbfish_mail'] ?? null;
	if ( ! $m ) return $t;
	list( $id, $order ) = $m;
	if ( 'customer_on_hold_order' === $id && 'We’ve received your order and it’s currently on hold until we can confirm your payment has been processed.' === $orig ) {
		return 'Otrzymaliśmy twoje zamówienie i oczekujemy na zaksięgowanie płatności.';
	}
	if ( 'customer_processing_order' === $id && 'Just to let you know &mdash; we’ve received your order, and it is now being processed.' === $orig ) {
		$przed = function_exists( 'pbfish_przed_zamowienie' ) ? pbfish_przed_zamowienie( $order ) : 0;
		if ( $przed ) return pbfish_mail_cod( $order )
			? 'Otrzymaliśmy twoje zamówienie. Zamówienie zawiera produkt w przedsprzedaży – wyślemy je maksymalnie do ' . $przed . ' dni (roboczych).'
			: 'Informujemy, że otrzymaliśmy płatność za twoje zamówienie. Zamówienie zawiera produkt w przedsprzedaży – wyślemy je maksymalnie do ' . $przed . ' dni (roboczych) od momentu otrzymania płatności.';
		return pbfish_mail_cod( $order )
			? 'Otrzymaliśmy twoje zamówienie i zabieramy się za pakowanie. Zamówienie wyślemy maksymalnie do 24 h (dni robocze).'
			: 'Informujemy, że otrzymaliśmy płatność za twoje zamówienie. Zamówienie wyślemy maksymalnie do 24 h (dni robocze) od momentu otrzymania płatności.';
	}
	if ( 'Here’s a reminder of what you’ve ordered:' === $orig ) return 'Szczegóły zamówienia:';
	return $t;
}, 10, 2 );

// ---------- Przycisk „Opłać zamówienie” (tylko gdy włączone Przelewy24) ----------
function pbfish_p24_wlaczone() {
	foreach ( array( 'woocommerce_p24-online-payments_settings', 'woocommerce_p24-card_settings' ) as $opt ) {
		$s = get_option( $opt );
		if ( is_array( $s ) && 'yes' === ( $s['enabled'] ?? '' ) ) return true;
	}
	// Przelewy24 przez interfejs Dotpay (pbfish-p24.php) – gdy włączona i ma ID + PIN
	$s = get_option( 'woocommerce_pbfish_p24_settings' );
	return is_array( $s ) && 'yes' === ( $s['enabled'] ?? '' ) && function_exists( 'pbfish_p24_cfg' ) && '' !== pbfish_p24_cfg()['id'] && '' !== pbfish_p24_cfg()['pin'];
}
// zamówienie „wstrzymane” (przelew) też można opłacić przez P24 ze strony płatności
add_filter( 'woocommerce_valid_order_statuses_for_payment', function ( $st ) {
	if ( pbfish_p24_wlaczone() && ! in_array( 'on-hold', $st, true ) ) $st[] = 'on-hold';
	return $st;
} );
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain, $email ) {
	if ( $sent_to_admin || ! $email || ! in_array( $email->id, array( 'customer_on_hold_order', 'customer_invoice' ), true ) ) return;
	if ( ! pbfish_p24_wlaczone() || ! $order instanceof WC_Order || pbfish_mail_cod( $order ) || ! $order->needs_payment() ) return;
	$url = $order->get_checkout_payment_url();
	if ( $plain ) { echo "Opłać zamówienie online (BLIK, przelew, karta): " . esc_url_raw( $url ) . "\n\n"; return; }
	echo '<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin:6px 0 22px"><tr><td style="border-radius:6px;background:#e07a1f">'
		. '<a href="' . esc_url( $url ) . '" style="display:inline-block;padding:13px 26px;font-family:Helvetica,Arial,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:6px">Opłać zamówienie</a>'
		. '</td></tr></table><p style="margin:-12px 0 20px;font-size:13px;color:#5d6f78">BLIK, szybki przelew lub karta – przez Przelewy24.</p>';
}, 5, 4 );
