<?php
/**
 * Konwersja (2026-12-11, decyzje właściciela):
 * 1. „Zamów do 12:00 – wyślemy dziś” na karcie produktu (pod przyciskiem koszyka) i w koszyku (nad podsumowaniem).
 *    Dni robocze pon–pt bez świąt PL (w tym Wigilia – dzień wolny od 2025). Po 12:00 / w dzień wolny: „Zamów teraz – wyślemy w …”.
 *    Nie pokazujemy przy przedsprzedaży (_pb_wysylka_dni) i braku na stanie; w koszyku – gdy jest w nim produkt z przedsprzedaży.
 *    Przelew tradycyjny: wysyłka liczona od zaksięgowania wpłaty (dopisek – zgodność z mailami i regulaminem).
 * 2. Przycisk Messenger (m.me/pbfishpl) na karcie produktu i w koszyku – zwykły link, bez skryptów Facebooka (bez zgody cookies).
 * Godzina graniczna: PBFISH_WYSYLKA_DO.
 */

const PBFISH_WYSYLKA_DO = 12;
const PBFISH_MESSENGER  = ''; // 2026-12-11: m.me/pbfishpl i m.me/1783096659429802 (ID strony) – na telefonie nie otwierają czatu; czeka na oficjalny link czatu z Meta Business Suite

function pbfish_swieta( $rok ) {
	static $c = array();
	if ( isset( $c[ $rok ] ) ) return $c[ $rok ];
	// Wielkanoc – algorytm Meeusa/Jonesa/Butchera (PHP w kontenerze nie ma rozszerzenia calendar / easter_days)
	$a = $rok % 19; $b = intdiv( $rok, 100 ); $c2 = $rok % 100; $dd = intdiv( $b, 4 ); $e = $b % 4; $f = intdiv( $b + 8, 25 ); $g = intdiv( $b - $f + 1, 3 );
	$h = ( 19 * $a + $b - $dd - $g + 15 ) % 30; $i = intdiv( $c2, 4 ); $k = $c2 % 4; $l = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7; $m = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$mies = intdiv( $h + $l - 7 * $m + 114, 31 ); $dzien = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;
	$wielkanoc = new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $rok, $mies, $dzien ), wp_timezone() );
	$d = array( "$rok-01-01", "$rok-01-06", "$rok-05-01", "$rok-05-03", "$rok-08-15", "$rok-11-01", "$rok-11-11", "$rok-12-24", "$rok-12-25", "$rok-12-26",
		$wielkanoc->format( 'Y-m-d' ), $wielkanoc->modify( '+1 day' )->format( 'Y-m-d' ), $wielkanoc->modify( '+49 days' )->format( 'Y-m-d' ), $wielkanoc->modify( '+60 days' )->format( 'Y-m-d' ) );
	return $c[ $rok ] = array_flip( $d );
}
function pbfish_dzien_roboczy( DateTimeImmutable $d ) {
	return (int) $d->format( 'N' ) <= 5 && ! isset( pbfish_swieta( (int) $d->format( 'Y' ) )[ $d->format( 'Y-m-d' ) ] );
}
// [ czy dziś przed godziną graniczną, znacznik czasu granicy (UTC), opis najbliższego dnia wysyłki ]
function pbfish_wysylka_kiedy() {
	$teraz = new DateTimeImmutable( 'now', wp_timezone() );
	$dzis  = pbfish_dzien_roboczy( $teraz ) && (int) $teraz->format( 'G' ) < PBFISH_WYSYLKA_DO;
	if ( $dzis ) return array( true, $teraz->setTime( PBFISH_WYSYLKA_DO, 0 )->getTimestamp(), 'dziś' );
	$d = $teraz->modify( '+1 day' )->setTime( 0, 0 );
	while ( ! pbfish_dzien_roboczy( $d ) ) $d = $d->modify( '+1 day' );
	$DNI = array( 1 => 'w poniedziałek', 'we wtorek', 'w środę', 'w czwartek', 'w piątek' );
	$jutro = $teraz->modify( '+1 day' )->format( 'Y-m-d' ) === $d->format( 'Y-m-d' );
	return array( false, 0, $jutro ? 'jutro' : $DNI[ (int) $d->format( 'N' ) ] );
}
function pbfish_wysylka_html( $kontekst = 'produkt' ) {
	[ $dzis, $do, $kiedy ] = pbfish_wysylka_kiedy();
	$h = $dzis
		? '<b>Zamów do ' . PBFISH_WYSYLKA_DO . ':00 – wyślemy dziś</b> <span class="pb-dzis-ile" data-do="' . $do . '"></span>'
		: '<b>Zamów teraz – wyślemy ' . esc_html( $kiedy ) . '</b>';
	return '<p class="pb-dzis pb-dzis-' . $kontekst . '"><span class="pb-dzis-ik" aria-hidden="true">🚚</span> ' . $h
		. '<small>Przy przelewie tradycyjnym – od zaksięgowania wpłaty.</small></p>';
}

// Karta produktu: pod przyciskiem „Do koszyka”.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product || ! $product->is_in_stock() ) return;
	if ( function_exists( 'pbfish_przed_dni' ) && pbfish_przed_dni( $product ) ) return;
	echo pbfish_wysylka_html( 'produkt' );
}, 31 );

// Koszyk (blokowy): nad podsumowaniem; nie przy produktach z przedsprzedaży.
function pbfish_koszyk_przedsprzedaz() {
	if ( ! WC()->cart || ! function_exists( 'pbfish_przed_dni' ) ) return false;
	foreach ( WC()->cart->get_cart() as $poz ) {
		$p = wc_get_product( $poz['product_id'] );
		if ( $p && pbfish_przed_dni( $p ) ) return true;
	}
	return false;
}

add_action( 'wp_footer', function () {
	$produkt = is_product();
	$koszyk  = is_cart();
	if ( ! $produkt && ! $koszyk ) return;
	$kosz_html = ( $koszyk && WC()->cart && ! WC()->cart->is_empty() && ! pbfish_koszyk_przedsprzedaz() ) ? pbfish_wysylka_html( 'koszyk' ) : '';
	?>
<?php if ( PBFISH_MESSENGER ) : ?><a class="pb-msg" href="<?php echo esc_url( PBFISH_MESSENGER ); ?>" target="_blank" rel="noopener" aria-label="Masz pytanie? Napisz do nas na Messengerze">
	<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path fill="#fff" d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.44 3.14 7.17.16.14.26.35.27.57l.05 1.78c.02.57.6.94 1.12.71l1.99-.88c.17-.07.36-.09.53-.04.91.25 1.89.39 2.9.39 5.64 0 10-4.13 10-9.7C22 6.13 17.64 2 12 2zm6 7.46l-2.94 4.66c-.47.74-1.47.93-2.17.4l-2.34-1.75a.6.6 0 0 0-.72 0l-3.16 2.4c-.42.32-.97-.18-.69-.63l2.94-4.66c.47-.74 1.47-.93 2.17-.4l2.34 1.75c.21.16.51.16.72 0l3.16-2.4c.42-.32.97.18.69.63z"/></svg>
	<span class="pb-msg-t">Masz pytanie? Napisz</span>
</a><?php endif; ?>
<script>
(function(){
	function ile(){ document.querySelectorAll('.pb-dzis-ile[data-do]').forEach(function(el){
		var s = parseInt(el.dataset.do,10) - Math.floor(Date.now()/1000);
		if (s <= 0) { var p = el.closest('.pb-dzis'); if (p) p.style.display = 'none'; return; }
		var h = Math.floor(s/3600), m = Math.floor(s%3600/60);
		el.textContent = '(zostało ' + (h ? h + ' h ' : '') + m + ' min)';
	}); }
	<?php if ( $kosz_html ) : ?>
	var html = <?php echo wp_json_encode( $kosz_html ); ?>, proby = 0;
	(function wstaw(){
		var cel = document.querySelector('.wp-block-woocommerce-cart-totals-block, .wc-block-cart__sidebar');
		if (!cel) { if (proby++ < 40) setTimeout(wstaw, 250); return; }
		if (!document.querySelector('.pb-dzis-koszyk')) { var d = document.createElement('div'); d.innerHTML = html; cel.insertBefore(d.firstChild, cel.firstChild); }
		ile();
	})();
	<?php endif; ?>
	ile(); setInterval(ile, 30000);
})();
</script>
<?php } );

add_action( 'wp_head', function () {
	if ( ! is_product() && ! is_cart() ) return; ?>
<style>
.pb-dzis{margin:10px 0 12px;padding:10px 12px;background:#eaf6ee;border:1px solid #bfe3cb;border-radius:8px;color:#13303d;font-size:14px;line-height:1.4}
.pb-dzis b{color:#1e6b3a}.pb-dzis-ile{color:#1e6b3a;white-space:nowrap}.pb-dzis small{display:block;color:#5b6b73;font-size:12px;margin-top:2px}
.pb-dzis-koszyk{margin:0 0 14px}
.pb-msg{position:fixed;right:16px;bottom:20px;z-index:90;display:flex;align-items:center;gap:8px;background:#0b4f6c;color:#fff !important;border-radius:28px;padding:11px 16px 11px 12px;box-shadow:0 4px 14px rgba(0,0,0,.22);text-decoration:none !important;font-size:14px;font-weight:600;line-height:1}
.pb-msg:hover{background:#093f57}
@media (max-width:849px){
	.pb-msg{padding:12px;right:12px;bottom:84px}.pb-msg-t{display:none} /* telefon: nad przyklejonym paskiem koszyka */
	body.woocommerce-cart .pb-msg{bottom:20px}
}
</style>
<?php } );
