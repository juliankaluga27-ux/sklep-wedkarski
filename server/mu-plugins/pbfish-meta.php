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
