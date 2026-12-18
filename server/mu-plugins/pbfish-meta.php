<?php
/**
 * Plugin Name: PB Fish – Meta Pixel tylko po zgodzie
 * Description: Pixel Meta i zdarzenia z serwera (Conversions API) wtyczki Facebook for WooCommerce działają tylko u osób,
 *              które w banerze Complianz zgodziły się na kategorię „Marketing” (RODO). Wersja 2026-12-05.
 */
defined( 'ABSPATH' ) || exit;

function pbfish_zgoda_marketing() {
	if ( function_exists( 'wp_has_consent' ) && wp_has_consent( 'marketing' ) ) return true;
	return isset( $_COOKIE['cmplz_marketing'] ) && 'allow' === $_COOKIE['cmplz_marketing'];
}
// Wtyczka Meta sprawdza ten filtr przed wstawieniem Pixela i przed wysłaniem każdego zdarzenia (także przez API z serwera).
add_filter( 'facebook_for_woocommerce_integration_pixel_enabled', function ( $on ) {
	if ( is_admin() && ! wp_doing_ajax() ) return $on; // panel: bez zmian
	return $on && pbfish_zgoda_marketing();
}, 99 );

// ===== Anonimowy licznik wejść z Facebooka / Instagrama (2026-12-18) =====
// Bez ciasteczek, bez IP, nic nie idzie do Meta – tylko zliczenie dzienne na serwerze (opcja pbfish_licznik_fb, 120 dni).
// „reklama” = utm_medium=paid / cpc lub utm_source fb|ig z kampanią; „fb_link” = sam fbclid (post, rolka albo reklama bez UTM).
add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) return;
	$fbclid = isset( $_GET['fbclid'] );
	$src = strtolower( sanitize_text_field( wp_unslash( $_GET['utm_source'] ?? '' ) ) );
	$med = strtolower( sanitize_text_field( wp_unslash( $_GET['utm_medium'] ?? '' ) ) );
	$fb_src = (bool) preg_match( '/^(fb|facebook|ig|instagram|meta)/', $src );
	if ( ! $fbclid && ! $fb_src ) return;
	$ua = strtolower( $_SERVER['HTTP_USER_AGENT'] ?? '' );
	if ( '' === $ua || preg_match( '/bot|crawl|spider|facebookexternalhit|preview|headless|lighthouse/', $ua ) ) return;
	$rodzaj = ( $fb_src && in_array( $med, array( 'paid', 'cpc', 'ads', 'paid_social' ), true ) ) ? 'reklama' : 'fb_link';
	$dzien  = current_time( 'Y-m-d' );
	$strona = substr( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), 0, 120 );
	$l = get_option( 'pbfish_licznik_fb', array() );
	if ( ! is_array( $l ) ) $l = array();
	$l[ $dzien ][ $rodzaj ] = ( $l[ $dzien ][ $rodzaj ] ?? 0 ) + 1;
	$l[ $dzien ]['strony'][ $strona ] = ( $l[ $dzien ]['strony'][ $strona ] ?? 0 ) + 1;
	if ( ! empty( $_GET['utm_campaign'] ) ) { $k = substr( sanitize_text_field( wp_unslash( $_GET['utm_campaign'] ) ), 0, 60 ); $l[ $dzien ]['kampanie'][ $k ] = ( $l[ $dzien ]['kampanie'][ $k ] ?? 0 ) + 1; }
	ksort( $l );
	$l = array_slice( $l, -120, null, true );
	update_option( 'pbfish_licznik_fb', $l, false );
}, 1 );

// Kokpit WP: ramka „Wejścia z Facebooka” (z licznika powyżej) – 7 i 30 dni, ostatnie dni, najczęstsze strony wejścia.
add_action( 'wp_dashboard_setup', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) return;
	wp_add_dashboard_widget( 'pbfish_licznik_fb', 'Wejścia z Facebooka / Instagrama (anonimowo, bez ciasteczek)', function () {
		$l = get_option( 'pbfish_licznik_fb', array() );
		if ( ! is_array( $l ) || ! $l ) { echo '<p>Brak wejść od uruchomienia licznika (18.12.2026).</p>'; return; }
		$sum = function ( $dni ) use ( $l ) { $od = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . ( $dni - 1 ) . ' days' ) ); $r = array( 'reklama' => 0, 'fb_link' => 0 );
			foreach ( $l as $d => $v ) if ( $d >= $od ) { $r['reklama'] += $v['reklama'] ?? 0; $r['fb_link'] += $v['fb_link'] ?? 0; } return $r; };
		$s7 = $sum( 7 ); $s30 = $sum( 30 );
		echo '<table class="widefat striped" style="margin-bottom:10px"><thead><tr><th></th><th>Z reklamy (UTM)</th><th>Z linku FB/IG</th></tr></thead><tbody>';
		echo '<tr><td>7 dni</td><td><b>' . (int) $s7['reklama'] . '</b></td><td><b>' . (int) $s7['fb_link'] . '</b></td></tr>';
		echo '<tr><td>30 dni</td><td>' . (int) $s30['reklama'] . '</td><td>' . (int) $s30['fb_link'] . '</td></tr>';
		foreach ( array_slice( array_reverse( $l, true ), 0, 7, true ) as $d => $v ) echo '<tr><td>' . esc_html( date_i18n( 'D j.m', strtotime( $d ) ) ) . '</td><td>' . (int) ( $v['reklama'] ?? 0 ) . '</td><td>' . (int) ( $v['fb_link'] ?? 0 ) . '</td></tr>';
		echo '</tbody></table>';
		$st = array(); foreach ( $l as $d => $v ) if ( $d >= gmdate( 'Y-m-d', strtotime( '-30 days' ) ) ) foreach ( ( $v['strony'] ?? array() ) as $s => $n ) $st[ $s ] = ( $st[ $s ] ?? 0 ) + $n;
		arsort( $st );
		if ( $st ) { echo '<p><b>Strony wejścia (30 dni):</b></p><ol style="margin-top:0">'; foreach ( array_slice( $st, 0, 5, true ) as $s => $n ) echo '<li>' . esc_html( $s ) . ' – ' . (int) $n . '</li>'; echo '</ol>'; }
		echo '<p class="description">„Z reklamy” = link z parametrami utm_source=fb&amp;utm_medium=paid. „Z linku FB/IG” = kliknięcie w post, rolkę albo reklamę bez UTM (parametr fbclid). Liczone na serwerze, bez danych osobowych.</p>';
	} );
} );
