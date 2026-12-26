<?php
/**
 * Konto klienta – DOBROWOLNE (decyzja właściciela 2026-12-26). Zakup jako gość zostaje.
 * Strona „Dziękujemy” (klasyczna, Flatsome – blokowe „delayed account creation” WooCommerce tu się nie wyświetla):
 * ramka „Załóż konto jednym kliknięciem” dla zamówienia gościa, gdy na ten e-mail nie ma jeszcze konta.
 * Konto: wc_create_new_customer (WooCommerce wysyła mail „Twoje konto zostało utworzone” z linkiem do ustawienia hasła),
 * wcześniejsze zamówienia z tym e-mailem przypisane do konta. Bez automatycznego logowania (hasło ustawia właściciel skrzynki z linku w mailu).
 */
defined( 'ABSPATH' ) || exit;

function pbfish_konto_mozna( $order ) {
	return $order instanceof WC_Order && ! $order->get_customer_id() && is_email( $order->get_billing_email() )
		&& ! email_exists( $order->get_billing_email() ) && ! is_user_logged_in()
		&& 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
}

// Założenie konta – w trakcie wyświetlania strony „Dziękujemy” (zamówienie jest już pokazane gościowi; po przypisaniu do konta
// kolejne otwarcie linku wymaga logowania – hasło klient ustawia z maila). Bez automatycznego logowania.
function pbfish_konto_zaloz( WC_Order $order ) {
	$id  = $order->get_id();
	$key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
	if ( ! hash_equals( $order->get_order_key(), $key ) || ! wp_verify_nonce( $_POST['_pbk'] ?? '', 'pbfish_konto_' . $id ) ) return 'blad';
	if ( ! pbfish_konto_mozna( $order ) ) return email_exists( $order->get_billing_email() ) ? 'jest' : 'blad';
	$uid = wc_create_new_customer( $order->get_billing_email(), '', '', array( 'first_name' => $order->get_billing_first_name(), 'last_name' => $order->get_billing_last_name() ) );
	if ( is_wp_error( $uid ) ) return 'blad';
	$c = new WC_Customer( $uid );
	foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'country', 'phone', 'email' ) as $f ) {
		$g = 'get_billing_' . $f; $s = 'set_billing_' . $f; $c->$s( $order->$g() );
		if ( 'phone' !== $f && 'email' !== $f ) { $gs = 'get_shipping_' . $f; $ss = 'set_shipping_' . $f; $c->$ss( $order->$gs() ); }
	}
	$c->save();
	wc_update_new_customer_past_orders( $uid ); // zamówienia z tym e-mailem → konto
	wc_get_order( $id )->add_order_note( 'Klient założył konto ze strony „Dziękujemy” (użytkownik #' . $uid . ').' );
	return 'ok';
}

add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) return;
	$st  = ( ! empty( $_POST['pbfish_konto'] ) && absint( $_POST['pbfish_konto'] ) === $order->get_id() ) ? pbfish_konto_zaloz( $order ) : '';
	$box = 'margin:24px 0;padding:18px 20px;border:1px solid #d6e3ea;border-radius:8px;background:#f4f8fa';
	if ( 'ok' === $st ) {
		echo '<div class="pb-konto-box" style="' . $box . '"><p style="margin:0;font-weight:600;color:#0b4f6c">✓ Konto założone.</p><p style="margin:6px 0 0">Na adres <strong>' . esc_html( $order->get_billing_email() ) . '</strong> wysłaliśmy link do ustawienia hasła. Po ustawieniu hasła i zalogowaniu zobaczysz w „Moje konto” swoje zamówienia i zapisany adres.</p></div>';
		return;
	}
	if ( 'jest' === $st ) {
		echo '<div class="pb-konto-box" style="' . $box . '"><p style="margin:0">Na ten adres e-mail jest już konto – <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">zaloguj się</a>.</p></div>';
		return;
	}
	if ( ! pbfish_konto_mozna( $order ) ) return;
	echo '<div class="pb-konto-box" style="' . $box . '"><p style="margin:0 0 4px;font-weight:600;font-size:1.1em;color:#0b4f6c">Załóż konto jednym kliknięciem</p>'
		. '<p style="margin:0 0 12px">Następnym razem nie wpiszesz adresu ponownie i zobaczysz historię zamówień. Konto jest dobrowolne – zamówienie jest już złożone.</p>'
		. '<form method="post" style="margin:0">' . wp_nonce_field( 'pbfish_konto_' . $order->get_id(), '_pbk', false, false )
		. '<input type="hidden" name="pbfish_konto" value="' . esc_attr( $order->get_id() ) . '">'
		. '<button type="submit" class="button primary" style="margin:0">Załóż konto</button></form>'
		. '<p style="margin:10px 0 0;font-size:13px;color:#5d6f78">Na ' . esc_html( $order->get_billing_email() ) . ' wyślemy link do ustawienia hasła. Dane przetwarzamy w celu prowadzenia konta – <a href="' . esc_url( get_privacy_policy_url() ) . '">polityka prywatności</a>.</p></div>';
}, 5 );
