<?php
/**
 * Zamówienia z płatnością online (Przelewy24) czekające na zapłatę – decyzja właściciela 2026-12-26:
 * 1. Mail do sklepu od razu po złożeniu zamówienia („czeka na płatność”), a nie dopiero po zapłacie
 *    (po zapłacie WooCommerce wysyła zwykły mail „Nowe zamówienie” – sygnał do pakowania).
 * 2. Nieopłacone zamówienie NIE jest anulowane automatycznie po 60 min – właściciel dzwoni/pisze i pomaga
 *    (np. wysyła „Opłać zamówienie” – szczegóły zamówienia z panelu). Anuluje ręcznie, gdy klient zrezygnuje (stan wraca).
 * 3. Stan magazynu zdejmowany od razu przy złożeniu (jak dotąd przy Dotpay), żeby towar czekał na klienta.
 */
defined( 'ABSPATH' ) || exit;

function pbfish_platnosc_online( $order ) {
	return $order instanceof WC_Order && in_array( $order->get_payment_method(), array( 'p24-online-payments', 'p24-card', 'p24-blik', 'pbfish_p24' ), true );
}

function pbfish_czeka_na_platnosc( $order ) {
	if ( ! pbfish_platnosc_online( $order ) || ! $order->has_status( array( 'pending', 'checkout-draft' ) ) ) return;
	if ( $order->get_meta( '_pb_mail_czeka' ) ) return;
	$order->update_meta_data( '_pb_mail_czeka', time() );
	$order->save();

	wc_maybe_reduce_stock_levels( $order->get_id() );

	$mails = WC()->mailer()->get_emails();
	if ( empty( $mails['WC_Email_New_Order'] ) ) return;
	$nr  = $order->get_order_number();
	$sub = function () use ( $nr ) { return 'Zamówienie nr ' . $nr . ' czeka na płatność (Przelewy24) – PB Fish'; };
	$hed = function () { return 'Nowe zamówienie – klient jeszcze nie zapłacił'; };
	$txt = function ( $order, $sent_to_admin ) {
		if ( ! $sent_to_admin ) return;
		echo '<p style="margin:0 0 16px;padding:12px 14px;background:#fff4e8;border-left:4px solid #e07a1f">Klient złożył zamówienie i przeszedł do Przelewy24, ale <strong>płatność jeszcze nie wpłynęła</strong>. '
			. 'Gdy zapłaci, przyjdzie zwykły mail „Nowe zamówienie” – wtedy pakujemy. Zamówienie nie anuluje się samo; jeśli klient nie zapłaci, możesz do niego zadzwonić lub wysłać link do płatności (zamówienie → „Wyślij klientowi szczegóły zamówienia”).</p>';
	};
	add_filter( 'woocommerce_email_subject_new_order', $sub, 99 );
	add_filter( 'woocommerce_email_heading_new_order', $hed, 99 );
	add_action( 'woocommerce_email_order_details', $txt, 1, 2 );
	$mails['WC_Email_New_Order']->trigger( $order->get_id(), $order );
	remove_filter( 'woocommerce_email_subject_new_order', $sub, 99 );
	remove_filter( 'woocommerce_email_heading_new_order', $hed, 99 );
	remove_action( 'woocommerce_email_order_details', $txt, 1 );
	// WooCommerce zapamiętuje „mail Nowe zamówienie wysłany” – kasujemy, żeby po zapłacie przyszedł zwykły mail (sygnał do pakowania)
	$order = wc_get_order( $order->get_id() );
	$order->set_new_order_email_sent( false );
	$order->save();
	$order->add_order_note( 'Wysłano do sklepu powiadomienie: zamówienie czeka na płatność online.' );
}
add_action( 'woocommerce_store_api_checkout_order_processed', 'pbfish_czeka_na_platnosc', 20 );
add_action( 'woocommerce_checkout_order_processed', function ( $id ) { pbfish_czeka_na_platnosc( wc_get_order( $id ) ); }, 20 );

// bez automatycznego anulowania nieopłaconych zamówień z płatnością online
add_filter( 'woocommerce_cancel_unpaid_order', function ( $cancel, $order ) {
	return pbfish_platnosc_online( $order ) ? false : $cancel;
}, 10, 2 );
