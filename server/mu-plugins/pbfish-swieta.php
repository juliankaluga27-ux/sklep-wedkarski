<?php
/**
 * Plugin Name: PB Fish – święta 2026
 * Description: „Zamów do 21.12 – dostawa przed Wigilią”: górny pasek i ramka dostawy na karcie produktu. Znika samo po terminie
 *              (PBFISH_SWIETA_DO). Na karcie przedsprzedaży tylko, gdy dziś + dni przedsprzedaży mieści się przed terminem wysyłki.
 *              Po świętach plik można usunąć. Wersja 2026-12-12.
 */
defined( 'ABSPATH' ) || exit;

const PBFISH_SWIETA_DO = '2026-12-21 12:00'; // ostatnie zamówienie: wysyłka 21.12, dostawa 22.12

function pbfish_swieta_aktywne() {
	$tz = new DateTimeZone( 'Europe/Warsaw' );
	return new DateTime( 'now', $tz ) < new DateTime( PBFISH_SWIETA_DO, $tz );
}

// Górny pasek: świąteczny termin na początku (na telefonie bez cen Paczkomatu/Kuriera, żeby zmieściło się w 1–2 liniach).
add_filter( 'theme_mod_topbar_left', function ( $html ) {
	if ( is_admin() || ! pbfish_swieta_aktywne() ) return $html;
	return '<span class="pb-top pb-top-xmas"><span style="white-space:nowrap">🎄 <b>Zamów do 21.12</b> – dostawa przed Wigilią</span><i class="pb-hide-sm">·</i><span class="pb-xm2" style="white-space:nowrap">Darmowa dostawa od <b>199 zł</b></span>'
		. '<span class="pb-hide-sm"><i>·</i>Paczkomat <b>15 zł</b><i>·</i>Kurier <b>17 zł</b></span></span>';
}, 20 );

/** Punkt w ramce dostawy na karcie produktu (pusty, gdy nie dotyczy). */
function pbfish_swieta_li( $p ) {
	if ( ! pbfish_swieta_aktywne() || ! $p instanceof WC_Product || ! $p->is_in_stock() ) return '';
	$d = function_exists( 'pbfish_przed_dni' ) ? pbfish_przed_dni( $p ) : 0;
	if ( $d ) {
		$tz = new DateTimeZone( 'Europe/Warsaw' );
		$wysylka = ( new DateTime( 'today', $tz ) )->modify( '+' . $d . ' days' );
		if ( $wysylka > new DateTime( substr( PBFISH_SWIETA_DO, 0, 10 ), $tz ) ) return '';
	}
	return '<li class="pb-xmas">🎄 <b>Zamów do pon. 21.12 (12:00)</b> – dostawa przed Wigilią</li>';
}

add_action( 'wp_head', function () {
	if ( ! pbfish_swieta_aktywne() ) return; ?>
<style>.pb-trust li.pb-xmas { color:#0b4f6c; } .pb-top-xmas b { color:#fff; }
@media (max-width:849px){ .pb-top-xmas { white-space:normal; display:block; text-align:center; line-height:1.4; } .pb-top-xmas .pb-xm2 { display:block; } #top-bar .flex-left { white-space:normal; } }</style>
<?php } );

// ---------- Baner promocji na stronie głównej: widoczny tylko, gdy kupon jest aktywny (opublikowany, nie wygasł, limit nie wyczerpany) ----------
// Skrócenie/wyłączenie promocji w panelu (Marketing → Kupony: data wygaśnięcia albo kosz) chowa też baner.
function pbfish_kupon_aktywny( $kod ) {
	$id = wc_get_coupon_id_by_code( $kod );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) return false;
	$c = new WC_Coupon( $id );
	if ( $c->get_date_expires() && time() > $c->get_date_expires()->getTimestamp() ) return false;
	if ( $c->get_usage_limit() && $c->get_usage_count() >= $c->get_usage_limit() ) return false;
	return true;
}
add_shortcode( 'pb_kupon_aktywny', function ( $a, $content = '' ) {
	$a = shortcode_atts( array( 'kod' => '' ), $a );
	return $a['kod'] && pbfish_kupon_aktywny( $a['kod'] ) ? do_shortcode( $content ) : '';
} );
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) return; ?>
<style>
.pb-baner-jasny .overlay { background-image:linear-gradient(90deg,rgba(255,255,255,.88) 0%,rgba(255,255,255,.7) 38%,rgba(255,255,255,0) 62%) !important; }
@media (max-width:549px){ .pb-baner-jasny .overlay { background-image:linear-gradient(180deg,rgba(255,255,255,.82) 0%,rgba(255,255,255,.6) 75%,rgba(255,255,255,.25) 100%) !important; } }
.pb-baner-jasny .button.primary.is-outline { color:#0b4f6c; border-color:#0b4f6c; }
</style>
<?php } );
