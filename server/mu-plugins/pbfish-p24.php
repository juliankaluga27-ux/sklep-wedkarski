<?php
/**
 * Przelewy24 przez interfejs Dotpay (konto przejęte z Dotpay) – BLIK, szybki przelew, karta.
 * Adres https://ssl.dotpay.pl/t2/ jest obsługiwany przez Przelewy24 (tak płaci molly.pl i june.pl).
 * Ustawienia: WooCommerce → Ustawienia → Płatności → „Przelewy24 (BLIK, przelew, karta)”:
 * ID konta (6 cyfr) i PIN z panelu (Ustawienia → Powiadomienia URLC). Bez ID/PIN bramka jest niewidoczna.
 * Potwierdzenie płatności: powiadomienie URLC na https://pbfish.pl/?pbfish_p24=urlc (podpis SHA-256 z PIN-em).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const PBFISH_P24_ID = 'pbfish_p24';

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) return;

	class WC_Gateway_Pbfish_P24 extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = PBFISH_P24_ID;
			$this->method_title       = 'Przelewy24 (BLIK, przelew, karta)';
			$this->method_description = 'Płatności Przelewy24 przez interfejs Dotpay (konto przejęte z Dotpay). Wpisz ID konta i PIN z panelu. Powiadomienia URLC: '
				. esc_html( pbfish_p24_urlc() );
			$this->has_fields         = false;
			$this->supports           = array( 'products' );
			$this->init_form_fields();
			$this->init_settings();
			$this->title       = $this->get_option( 'title' );
			$this->description = $this->get_option( 'description' );
			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		}
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'     => array( 'title' => 'Włączona', 'type' => 'checkbox', 'label' => 'Pokazuj w koszyku', 'default' => 'no' ),
				'title'       => array( 'title' => 'Nazwa w koszyku', 'type' => 'text', 'default' => 'Przelewy24 – BLIK, szybki przelew, karta' ),
				'description' => array( 'title' => 'Opis w koszyku', 'type' => 'textarea', 'default' => 'Po złożeniu zamówienia przejdziesz do Przelewy24 i zapłacisz BLIK-iem, szybkim przelewem lub kartą. Wysyłamy od razu po opłaceniu.' ),
				'dp_id'       => array( 'title' => 'ID konta (Dotpay)', 'type' => 'text', 'default' => '', 'description' => '6 cyfr – numer konta z panelu.' ),
				'dp_pin'      => array( 'title' => 'PIN (Dotpay)', 'type' => 'password', 'default' => '', 'description' => 'PIN z panelu (Ustawienia → Powiadomienia / URLC).' ),
				'testowa'     => array( 'title' => 'Tryb testowy', 'type' => 'checkbox', 'label' => 'Środowisko testowe (ssl.dotpay.pl/test_payment) – tylko dla konta testowego', 'default' => 'no' ),
			);
		}
		public function is_available() {
			return parent::is_available() && pbfish_p24_cfg()['id'] !== '' && pbfish_p24_cfg()['pin'] !== '';
		}
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) return array( 'result' => 'failure' );
			$order->update_status( 'pending', 'Przekierowanie do Przelewy24.' );
			wc_maybe_reduce_stock_levels( $order_id ); // stan zdjęty od razu (jak przy przelewie); anulowanie nieopłaconego oddaje
			WC()->cart->empty_cart();
			return array( 'result' => 'success', 'redirect' => pbfish_p24_url( $order ) );
		}
	}

	add_filter( 'woocommerce_payment_gateways', function ( $g ) { $g[] = 'WC_Gateway_Pbfish_P24'; return $g; } );
} );

function pbfish_p24_cfg() {
	$s = get_option( 'woocommerce_' . PBFISH_P24_ID . '_settings', array() );
	return array(
		'id'   => preg_replace( '/\D/', '', (string) ( $s['dp_id'] ?? '' ) ),
		'pin'  => trim( (string) ( $s['dp_pin'] ?? '' ) ),
		'host' => ( 'yes' === ( $s['testowa'] ?? 'no' ) ) ? 'https://ssl.dotpay.pl/test_payment/' : 'https://dproxy.przelewy24.pl/t2/', // adres jak w molly.pl (ssl.dotpay.pl/t2/ też działa)
	);
}
function pbfish_p24_urlc() { return home_url( '/?pbfish_p24=urlc' ); }

/** Adres płatności z podpisem chk (kolejność pól wg dokumentacji Dotpay: api_version, charset, lang, id, amount, …). */
function pbfish_p24_url( WC_Order $order ) {
	$c = pbfish_p24_cfg();
	$control = (string) $order->get_meta( '_pb_p24_control' );
	if ( '' === $control ) {
		$control = $order->get_id() . '-' . wp_generate_password( 10, false );
		$order->update_meta_data( '_pb_p24_control', $control );
		$order->save();
	}
	$p = array(
		'api_version' => 'dev',
		'lang'        => 'pl',
		'id'          => $c['id'],
		'amount'      => number_format( (float) $order->get_total(), 2, '.', '' ),
		'currency'    => $order->get_currency(),
		'description' => 'PB Fish - zamówienie nr ' . $order->get_order_number(),
		'control'     => $control,
		'url'         => $order->get_checkout_order_received_url(),
		'type'        => '0',
		'buttontext'  => 'Wróć do sklepu PB Fish',
		'urlc'        => pbfish_p24_urlc(),
		'firstname'   => $order->get_billing_first_name(),
		'lastname'    => $order->get_billing_last_name(),
		'email'       => $order->get_billing_email(),
		'p_info'      => 'PB Fish (pbfish.pl)',   // na stronie P24: „Online Trade Services Kamil Kaluga przypisane do: PB Fish (pbfish.pl)”
		'p_email'     => 'sklep@pbfish.pl',
	);
	$p['chk'] = hash( 'sha256', $c['pin'] . implode( '', array_values( $p ) ) );
	return $c['host'] . '?' . http_build_query( $p, '', '&', PHP_QUERY_RFC3986 );
}

/** Podpis powiadomienia URLC – pola w kolejności z dokumentacji; zapasowo: wszystkie pola w kolejności wysłania. */
function pbfish_p24_podpis_ok( array $d, $pin ) {
	if ( empty( $d['signature'] ) ) return false;
	$pola = array( 'id', 'operation_number', 'operation_type', 'operation_status', 'operation_amount', 'operation_currency',
		'operation_withdrawal_amount', 'operation_commission_amount', 'is_completed', 'operation_original_amount',
		'operation_original_currency', 'operation_datetime', 'operation_related_number', 'control', 'description', 'email',
		'p_info', 'p_email', 'credit_card_issuer_identification_number', 'credit_card_masked_number', 'credit_card_expiration_year',
		'credit_card_expiration_month', 'credit_card_brand_codename', 'credit_card_brand_code', 'credit_card_unique_identifier',
		'credit_card_id', 'channel', 'channel_country', 'geoip_country', 'payer_bank_account_name', 'payer_bank_account',
		'payer_transfer_title', 'blik_voucher_pin', 'blik_voucher_amount', 'blik_voucher_amount_used', 'channel_reference_id',
		'operation_seller_code' );
	$s1 = $pin;
	foreach ( $pola as $k ) $s1 .= isset( $d[ $k ] ) ? (string) $d[ $k ] : '';
	$s2 = $pin;
	foreach ( $d as $k => $v ) if ( 'signature' !== $k && is_scalar( $v ) ) $s2 .= (string) $v;
	$sig = strtolower( (string) $d['signature'] );
	return hash_equals( hash( 'sha256', $s1 ), $sig ) || hash_equals( hash( 'sha256', $s2 ), $sig );
}

// ---------- Powiadomienie URLC (Przelewy24/Dotpay → sklep) ----------
add_action( 'wp_loaded', function () { // po pełnym starcie WooCommerce (na 'init' 1 wc_get_order zwracał false – test 15.12)
	if ( ( $_GET['pbfish_p24'] ?? '' ) !== 'urlc' ) return;
	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	$d = wp_unslash( $_POST );
	$c = pbfish_p24_cfg();
	$log = function ( $m ) { if ( function_exists( 'wc_get_logger' ) ) wc_get_logger()->info( $m, array( 'source' => 'pbfish-p24' ) ); };
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || '' === $c['pin'] ) { status_header( 400 ); echo 'ERR'; exit; }
	// serwery powiadomień Przelewy24 (z ustawień molly.pl) – tylko do logu; bezpieczeństwo zapewnia podpis z PIN-em
	$ip = trim( explode( ',', (string) ( $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ) )[0] );
	if ( ! in_array( $ip, array( '5.252.202.255', '5.252.202.254', '20.215.81.124', '193.178.213.118' ), true ) ) $log( "URLC z nieznanego IP $ip" );
	if ( ! pbfish_p24_podpis_ok( $d, $c['pin'] ) || (string) ( $d['id'] ?? '' ) !== $c['id'] ) {
		$log( 'URLC odrzucone (podpis/ID): ' . wp_json_encode( array_intersect_key( $d, array_flip( array( 'id', 'operation_number', 'operation_status', 'control' ) ) ) ) );
		status_header( 400 ); echo 'ERR'; exit;
	}
	$control = (string) ( $d['control'] ?? '' );
	$order   = wc_get_order( (int) strtok( $control, '-' ) );
	if ( ! $order || ! hash_equals( (string) $order->get_meta( '_pb_p24_control' ), $control ) ) {
		$log( 'URLC: brak zamówienia dla control ' . $control ); echo 'OK'; exit; // podpis poprawny – nie ponawiaj
	}
	$typ = (string) ( $d['operation_type'] ?? '' ); $st = (string) ( $d['operation_status'] ?? '' ); $nr = (string) ( $d['operation_number'] ?? '' );
	$log( "URLC #{$order->get_id()}: $typ $st $nr " . ( $d['operation_amount'] ?? '' ) . ' ' . ( $d['operation_currency'] ?? '' ) );
	if ( 'payment' === $typ && 'completed' === $st ) {
		$kwota_ok = abs( (float) ( $d['operation_original_amount'] ?? $d['operation_amount'] ?? 0 ) - (float) $order->get_total() ) < 0.01
			&& ( $d['operation_original_currency'] ?? $d['operation_currency'] ?? '' ) === $order->get_currency();
		if ( ! $kwota_ok ) {
			$order->add_order_note( 'Przelewy24: wpłata ' . ( $d['operation_original_amount'] ?? $d['operation_amount'] ?? '?' ) . ' ' . ( $d['operation_currency'] ?? '' ) . " (transakcja $nr) NIE zgadza się z kwotą zamówienia – sprawdź ręcznie." );
		} elseif ( $order->needs_payment() || $order->has_status( array( 'pending', 'on-hold', 'failed', 'cancelled' ) ) ) {
			if ( $order->has_status( 'cancelled' ) ) $order->add_order_note( 'Uwaga: płatność przyszła po anulowaniu zamówienia – sprawdź stan magazynu.' );
			$order->add_order_note( "Przelewy24: płatność potwierdzona (transakcja $nr" . ( ! empty( $d['channel'] ) ? ', kanał ' . $d['channel'] : '' ) . ').' );
			$order->payment_complete( $nr );
		}
	} elseif ( 'payment' === $typ && 'rejected' === $st ) {
		if ( $order->needs_payment() ) $order->add_order_note( "Przelewy24: płatność odrzucona (transakcja $nr). Klient może zapłacić ponownie ze strony zamówienia." );
	} elseif ( 'refund' === $typ && 'completed' === $st ) {
		$order->add_order_note( "Przelewy24: zwrot " . ( $d['operation_amount'] ?? '' ) . ' ' . ( $d['operation_currency'] ?? '' ) . " (transakcja $nr)." );
	}
	echo 'OK'; exit;
} );

// ---------- Strona „dziękujemy” – płatność jeszcze niepotwierdzona ----------
add_action( 'woocommerce_thankyou_' . PBFISH_P24_ID, function ( $order_id ) {
	$o = wc_get_order( $order_id );
	if ( ! $o || ! $o->needs_payment() ) return;
	$fail = isset( $_GET['status'] ) && 'FAIL' === strtoupper( (string) $_GET['status'] );
	echo '<div class="pb-p24-info" style="border:1px solid #e07a1f;border-radius:8px;padding:14px 16px;margin:0 0 20px;background:#fff7ef">'
		. ( $fail ? '<strong>Płatność nie została zakończona.</strong> ' : '<strong>Czekamy na potwierdzenie płatności z Przelewy24</strong> – zwykle do minuty. Strona odświeży się sama. ' )
		. '<a href="' . esc_url( $o->get_checkout_payment_url() ) . '">' . ( $fail ? 'Zapłać ponownie' : 'Jeśli płatność się nie udała – zapłać ponownie' ) . '</a>.</div>';
	// automatyczne odświeżanie co 6 s (najwyżej 3 min), aż przyjdzie potwierdzenie URLC
	if ( ! $fail ) echo "<script>(function(){var k='pbp24_'+" . (int) $order_id . ",n=+(sessionStorage.getItem(k)||0);if(n<30){sessionStorage.setItem(k,n+1);setTimeout(function(){location.reload();},6000);}})();</script>";
} );

add_action( 'woocommerce_thankyou_' . PBFISH_P24_ID, function ( $order_id ) {
	$o = wc_get_order( $order_id );
	if ( ! $o || $o->needs_payment() || ! $o->is_paid() ) return;
	echo '<div class="pb-p24-ok" style="border:1px solid #2e7d32;border-radius:8px;padding:14px 16px;margin:0 0 20px;background:#f1f8f1"><strong>✓ Płatność otrzymana.</strong> Zamówienie przekazaliśmy do realizacji – potwierdzenie wysłaliśmy e-mailem.</div>';
}, 9 );

// ---------- Koszyk blokowy ----------
add_action( 'woocommerce_blocks_loaded', function () {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) return;
	class Pbfish_P24_Blocks extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
		protected $name = PBFISH_P24_ID;
		public function initialize() { $this->settings = get_option( 'woocommerce_' . PBFISH_P24_ID . '_settings', array() ); }
		public function is_active() {
			$g = WC()->payment_gateways() ? ( WC()->payment_gateways()->payment_gateways()[ PBFISH_P24_ID ] ?? null ) : null;
			return $g && 'yes' === $g->enabled && pbfish_p24_cfg()['id'] !== '' && pbfish_p24_cfg()['pin'] !== '';
		}
		public function get_payment_method_script_handles() {
			wp_register_script( 'pbfish-p24-blocks', content_url( 'mu-plugins/pbfish-p24/blocks.js' ),
				array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ), '1', true );
			return array( 'pbfish-p24-blocks' );
		}
		public function get_payment_method_data() {
			return array(
				'title'       => $this->settings['title'] ?? 'Przelewy24 – BLIK, szybki przelew, karta',
				'description' => $this->settings['description'] ?? '',
			);
		}
	}
	add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $reg ) { $reg->register( new Pbfish_P24_Blocks() ); } );
} );

// ---------- Narzędzie: sprawdzenie innego konta Dotpay (ID + PIN) bez zapisywania (2026-12-16) ----------
// WooCommerce → Sprawdź konto Dotpay. Tworzy testową płatność 1 zł (bez płacenia) i patrzy, czy Przelewy24 pokazuje stronę
// płatności (trnRequest = ID i PIN poprawne) czy błąd (trnError). PIN nie jest nigdzie zapisywany ani logowany.
add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Sprawdź konto Dotpay', 'Sprawdź konto Dotpay', 'manage_woocommerce', 'pbfish-dotpay-test', 'pbfish_dotpay_test_strona' );
}, 99 );
function pbfish_dotpay_sprawdz( $id, $pin ) {
	$p = array( 'api_version' => 'dev', 'lang' => 'pl', 'id' => $id, 'amount' => '1.00', 'currency' => 'PLN', 'description' => 'Test konta', 'control' => 'test-' . time(), 'url' => home_url( '/' ), 'type' => '0' );
	$p['chk'] = hash( 'sha256', $pin . implode( '', $p ) );
	$url = 'https://dproxy.przelewy24.pl/t2/?' . http_build_query( $p, '', '&', PHP_QUERY_RFC3986 );
	for ( $i = 0; $i < 6; $i++ ) {
		$r = wp_remote_get( $url, array( 'redirection' => 0, 'timeout' => 20 ) );
		if ( is_wp_error( $r ) ) return 'blad';
		$l = wp_remote_retrieve_header( $r, 'location' );
		if ( ! $l ) break;
		$url = $l;
	}
	if ( false !== strpos( $url, '/trnRequest/' ) ) return 'ok';
	if ( false !== strpos( $url, '/trnError/' ) ) return 'zle';
	return 'blad';
}
function pbfish_dotpay_test_strona() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) return;
	$wynik = ''; $id = '';
	if ( isset( $_POST['pb_dt_id'] ) && check_admin_referer( 'pb_dotpay_test' ) ) {
		$id  = preg_replace( '/\D/', '', (string) wp_unslash( $_POST['pb_dt_id'] ) );
		$pin = trim( (string) wp_unslash( $_POST['pb_dt_pin'] ?? '' ) );
		$w   = ( $id && $pin ) ? pbfish_dotpay_sprawdz( $id, $pin ) : 'puste';
		$M = array(
			'ok'    => array( '#2e7d32', '✓ Działa: Przelewy24 przyjął ID ' . $id . ' i PIN (pokazał stronę płatności). Tych danych można użyć w nowym sklepie.' ),
			'zle'   => array( '#b91c1c', '✗ Nie działa: Przelewy24 odrzucił ID ' . $id . ' albo PIN (strona błędu). Sprawdź PIN – bez spacji na początku i końcu.' ),
			'blad'  => array( '#b45309', 'Nie udało się połączyć z Przelewy24 – spróbuj za chwilę.' ),
			'puste' => array( '#b45309', 'Wpisz ID i PIN.' ),
		);
		$wynik = '<div style="border:2px solid ' . $M[ $w ][0] . ';padding:12px 14px;margin:14px 0;background:#fff;font-size:15px;color:' . $M[ $w ][0] . '"><strong>' . esc_html( $M[ $w ][1] ) . '</strong></div>';
	}
	echo '<div class="wrap"><h1>Sprawdź konto Dotpay / Przelewy24</h1><p>Sprawdza, czy ID i PIN konta (interfejs Dotpay) działają – np. konto june.pl przed przenosinami. '
		. 'Nic nie jest płacone ani zapisywane (PIN znika po sprawdzeniu). Nie zmienia płatności pbfish.</p>' . $wynik
		. '<form method="post" autocomplete="off">' . wp_nonce_field( 'pb_dotpay_test', '_wpnonce', true, false )
		. '<table class="form-table"><tr><th><label for="pb_dt_id">ID konta</label></th><td><input name="pb_dt_id" id="pb_dt_id" type="text" inputmode="numeric" value="' . esc_attr( $id ) . '" class="regular-text"></td></tr>'
		. '<tr><th><label for="pb_dt_pin">PIN</label></th><td><input name="pb_dt_pin" id="pb_dt_pin" type="password" autocomplete="new-password" class="regular-text"></td></tr></table>'
		. '<p><button class="button button-primary">Sprawdź</button></p></form></div>';
}
