<?php
/**
 * Plugin Name: PB Fish – darmowa dostawa: pasek postępu i „Dobierz do darmowej dostawy”
 * Description: Pasek „brakuje X zł do darmowej dostawy” (koszyk, zamówienie, mini-koszyk, karta produktu) i 4 propozycje
 *              produktów w koszyku dobrane do brakującej kwoty i zawartości koszyka. Próg: opcja pbfish_darmowa_od. Wersja 2026-12-07.
 */
defined( 'ABSPATH' ) || exit;

function pbfish_kosz_prog() { return (float) get_option( 'pbfish_darmowa_od', 0 ); }
function pbfish_kosz_suma() { // jak w filtrze darmowej dostawy (pbfish.php): produkty brutto po rabatach
	if ( ! WC()->cart ) return 0.0;
	$c = WC()->cart;
	return (float) $c->get_subtotal() + (float) $c->get_subtotal_tax() - (float) $c->get_discount_total() - (float) $c->get_discount_tax();
}
function pbfish_kosz_pasek( $suma, $kompakt = false ) {
	$prog = pbfish_kosz_prog();
	if ( $prog <= 0 ) return '';
	$brak = max( 0, $prog - $suma );
	$proc = min( 100, $prog > 0 ? round( $suma / $prog * 100 ) : 100 );
	$txt = $brak > 0
		? 'Dorzuć jeszcze <b>' . wc_price( $brak ) . '</b>, a dostawa będzie <b>gratis</b> 🚚'
		: '✓ <b>Masz darmową dostawę</b> – Paczkomat i Kurier za 0 zł';
	return '<div class="pb-dd' . ( $brak > 0 ? '' : ' pb-dd-ok' ) . ( $kompakt ? ' pb-dd-k' : '' ) . '"><div class="pb-dd-t">' . $txt . '</div><div class="pb-dd-bar"><i style="width:' . $proc . '%"></i></div></div>';
}

// ---------- Mini-koszyk (nagłówek, odświeżany przez WooCommerce po dodaniu produktu) ----------
add_action( 'woocommerce_before_mini_cart_contents', function () {
	if ( WC()->cart && ! WC()->cart->is_empty() ) echo pbfish_kosz_pasek( pbfish_kosz_suma(), true );
} );

// ---------- Karta produktu: pod przyciskiem „Dodaj do koszyka” ----------
add_action( 'woocommerce_after_add_to_cart_form', function () {
	global $product; static $byl = false;
	$prog = pbfish_kosz_prog();
	if ( $byl || ! $product || $prog <= 0 || ! $product->is_in_stock() ) return; // raz (przyklejony pasek koszyka powtarza formularz)
	$byl = true;
	$cena = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $product );
	$teraz = pbfish_kosz_suma(); $po = $teraz + $cena;
	if ( $teraz >= $prog ) $t = '✓ Masz już darmową dostawę – ten produkt też wyślemy gratis.';
	elseif ( $po >= $prog ) $t = '🚚 Z tym produktem masz <b>darmową dostawę</b>.';
	else $t = '🚚 Z tym produktem do darmowej dostawy zabraknie <b>' . wc_price( $prog - $po ) . '</b>.';
	echo '<p class="pb-dd-prod">' . $t . '</p>';
}, 15 );

// ---------- Propozycje do koszyka ----------
function pbfish_kosz_propozycje( $ile = 4 ) {
	if ( ! WC()->cart ) return array( array(), '' );
	$w_koszyku = array(); $kat = array(); $metody = ''; $wedka = false; $balalajka = false;
	foreach ( WC()->cart->get_cart() as $it ) {
		$pid = (int) $it['product_id']; $w_koszyku[] = $pid; $w_koszyku[] = (int) $it['variation_id'];
		$p = wc_get_product( $pid ); if ( ! $p ) continue;
		$kat = array_merge( $kat, wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'slugs' ) ) );
		if ( has_term( 'wedki-podlodowe', 'product_cat', $pid ) ) { $wedka = true; $metody .= ' ' . $p->get_attribute( 'pa_metoda' ); if ( mb_stripos( $p->get_name(), 'Bałałajka' ) !== false ) $balalajka = true; }
	}
	$cele = array();
	if ( $wedka ) {
		if ( stripos( $metody, 'balans' ) !== false ) $cele[] = 'balansowki';
		if ( stripos( $metody, 'blasz' ) !== false ) $cele[] = 'blachy-podlodowe';
		if ( ! $cele ) $cele = array( 'balansowki', 'blachy-podlodowe' );
		$cele[] = 'pudelka-wedkarskie';
	}
	if ( array_intersect( $kat, array( 'balansowki', 'blachy-podlodowe', 'przynety-vib' ) ) ) $cele = array_merge( $cele, array( 'balansowki', 'blachy-podlodowe', 'przynety-vib', 'pudelka-wedkarskie' ) );
	if ( in_array( 'kolowrotki-podlodowe', $kat, true ) && ! $wedka ) $cele[] = 'wedki-podlodowe';
	if ( ! $cele ) $cele = array( 'balansowki', 'blachy-podlodowe' );
	$cele = array_values( array_unique( $cele ) );
	$kand = array();
	foreach ( wc_get_products( array( 'limit' => 60, 'status' => 'publish', 'stock_status' => 'instock', 'category' => $cele, 'exclude' => array_filter( $w_koszyku ) ) ) as $p ) {
		if ( $balalajka && has_term( 'kolowrotki-podlodowe', 'product_cat', $p->get_id() ) ) continue;
		$cena = $p->is_type( 'variable' ) ? (float) $p->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $p );
		if ( $cena <= 0 ) continue;
		$kand[] = array( $p, $cena );
	}
	$brak = max( 0, pbfish_kosz_prog() - pbfish_kosz_suma() );
	if ( $brak > 0 ) {
		// najpierw produkty, które same domykają próg (najtańsze z nich), potem pozostałe od najdroższych
		usort( $kand, function ( $a, $b ) use ( $brak ) {
			$ad = $a[1] >= $brak; $bd = $b[1] >= $brak;
			if ( $ad !== $bd ) return $ad ? -1 : 1;
			return $ad ? $a[1] <=> $b[1] : $b[1] <=> $a[1];
		} );
		// bez drogich wędek, gdy brakuje niewiele
		$kand = array_values( array_filter( $kand, fn( $x ) => $x[1] <= max( $brak + 40, 45 ) ) ) ?: $kand;
		$naglowek = 'Dobierz do darmowej dostawy';
	} else { shuffle( $kand ); $naglowek = 'Pasuje do Twojego koszyka'; }
	return array( array_slice( $kand, 0, $ile ), $naglowek );
}
function pbfish_kosz_propozycje_html() {
	list( $lista, $nagl ) = pbfish_kosz_propozycje( 4 );
	if ( ! $lista ) return '';
	$h = '<div class="pb-dob"><div class="pb-dob-t">' . esc_html( $nagl ) . '</div><div class="pb-dob-g">';
	foreach ( $lista as list( $p, $cena ) ) {
		$url = $p->get_permalink(); $nazwa = preg_replace( '/\s(podlodowa|podlodowy|podlodowe)\b/u', '', preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0] );
		$btn = $p->is_type( 'simple' ) && $p->is_purchasable()
			? '<button type="button" class="pb-dob-add" data-id="' . (int) $p->get_id() . '">+ Dodaj</button>'
			: '<a class="pb-dob-add pb-dob-wyb" href="' . esc_url( $url ) . '">Wybierz wagę</a>';
		$h .= '<div class="pb-dob-i"><a href="' . esc_url( $url ) . '" class="pb-dob-img"><img src="' . esc_url( wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src() ) . '" alt="" width="300" height="300" decoding="async"></a>'
			. '<a href="' . esc_url( $url ) . '" class="pb-dob-n">' . esc_html( $nazwa ) . '</a><span class="pb-dob-c">' . ( $p->is_type( 'variable' ) ? 'od ' : '' ) . wc_price( $cena ) . '</span>' . $btn . '</div>';
	}
	return $h . '</div></div>';
}
add_action( 'wp_ajax_pbfish_dobierz', 'pbfish_kosz_ajax' );
add_action( 'wp_ajax_nopriv_pbfish_dobierz', 'pbfish_kosz_ajax' );
function pbfish_kosz_ajax() {
	if ( function_exists( 'wc_load_cart' ) && ! WC()->cart ) wc_load_cart();
	$pusty = ! WC()->cart || WC()->cart->is_empty();
	wp_send_json( array( 'pasek' => $pusty ? '' : pbfish_kosz_pasek( pbfish_kosz_suma() ), 'propozycje' => ( $pusty || empty( $_GET['p'] ) ) ? '' : pbfish_kosz_propozycje_html() ) );
}

// ---------- Koszyk i zamówienie (bloki WooCommerce): wstawienie i odświeżanie przy każdej zmianie koszyka ----------
add_action( 'wp_footer', function () {
	if ( ! ( is_cart() || is_checkout() ) || is_order_received_page() ) return; ?>
<script>
(function(){
	var url = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, koszyk = <?php echo is_cart() ? 'true' : 'false'; ?>, t, ost = '';
	function miejsce(cls, sel, przed) {
		var el = document.querySelector('.' + cls); if (el) return el;
		var cel = document.querySelector(sel); if (!cel) return null;
		el = document.createElement('div'); el.className = cls;
		if (przed) cel.parentNode.insertBefore(el, cel); else cel.appendChild(el);
		return el;
	}
	function odswiez() {
		fetch(url + '?action=pbfish_dobierz&p=' + (koszyk ? 1 : 0), { credentials: 'same-origin' }).then(function(r){ return r.json(); }).then(function(d){
			var a = koszyk ? miejsce('pb-dd-box', '.wc-block-cart-items, .wp-block-woocommerce-cart-line-items-block', true)
			               : miejsce('pb-dd-box', '.wp-block-woocommerce-checkout-order-summary-block, .wc-block-components-order-summary', true);
			if (a) a.innerHTML = d.pasek || '';
			if (koszyk) { var b = miejsce('pb-dob-box', '.wp-block-woocommerce-cart-items-block, .wc-block-cart__main', false); if (b) b.innerHTML = d.propozycje || ''; }
		}).catch(function(){});
	}
	function zaplanuj(){ clearTimeout(t); t = setTimeout(odswiez, 350); }
	document.addEventListener('click', function(e){
		var b = e.target.closest('.pb-dob-add[data-id]'); if (!b) return;
		e.preventDefault(); b.disabled = true; b.textContent = '…';
		var gotowe = function(){ b.textContent = '✓ Dodano'; zaplanuj(); };
		if (window.wp && wp.data && wp.data.dispatch('wc/store/cart') && wp.data.dispatch('wc/store/cart').addItemToCart) {
			wp.data.dispatch('wc/store/cart').addItemToCart(parseInt(b.dataset.id, 10), 1).then(gotowe).catch(function(){ location.href = '?add-to-cart=' + b.dataset.id; });
		} else { location.href = '?add-to-cart=' + b.dataset.id; }
	});
	function start() {
		odswiez();
		if (window.wp && wp.data && wp.data.subscribe) {
			wp.data.subscribe(function(){
				try { var s = wp.data.select('wc/store/cart'); if (!s) return; var tt = s.getCartTotals(); var k = JSON.stringify([tt.total_items, tt.total_items_tax, tt.total_discount, s.getCartData().itemsCount]); if (k !== ost) { ost = k; zaplanuj(); } } catch(e) {}
			});
		}
	}
	var proby = 0; (function czekaj(){ if (document.querySelector('.wc-block-cart-items, .wp-block-woocommerce-checkout-order-summary-block, .wc-block-components-order-summary') || proby++ > 40) start(); else setTimeout(czekaj, 250); })();
})();
</script>
<?php } );

add_action( 'wp_head', function () { ?>
<style>
.pb-dd { margin:0 0 16px; padding:12px 14px; background:#fff8f1; border:1px solid #f3d3b2; border-radius:10px; }
.pb-dd-ok { background:#eef8f0; border-color:#bfe3c8; }
.pb-dd-t { font-size:15px; color:#13303d; margin-bottom:8px; } .pb-dd-t .amount { color:#e07a1f; } .pb-dd-ok .pb-dd-t { color:#14692b; margin-bottom:0; }
.pb-dd-bar { height:8px; background:#f1e1d1; border-radius:5px; overflow:hidden; } .pb-dd-bar i { display:block; height:100%; background:#e07a1f; border-radius:5px; transition:width .4s; }
.pb-dd-ok .pb-dd-bar { display:none; }
.pb-dd-k { margin:8px 10px 12px; padding:9px 10px; } .pb-dd-k .pb-dd-t { font-size:13px; margin-bottom:6px; }
.pb-dd-prod { margin:6px 0 4px; font-size:14px; color:#2b3a42; } .pb-dd-prod .amount { color:#e07a1f; font-weight:700; }
.pb-dob { margin:22px 0 10px; } .pb-dob-t { font-size:16px; font-weight:700; color:#13303d; margin-bottom:10px; }
.pb-dob-g { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
.pb-dob-i { display:flex; flex-direction:column; gap:4px; padding:8px; border:1px solid #e3e9ee; border-radius:10px; background:#fff; }
.pb-dob-img img { width:100%; aspect-ratio:1/1; object-fit:contain; background:#f3f6f8; border-radius:8px; display:block; }
.pb-dob-n { font-size:13px; line-height:1.3; color:#13303d; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; min-height:34px; }
.pb-dob-c { font-size:14px; font-weight:700; color:#13303d; }
.pb-dob-add { margin:2px 0 0 !important; padding:6px 8px !important; min-height:0 !important; line-height:1.2 !important; font-size:13px !important; font-weight:600; border:1px solid #e07a1f !important; background:#fff !important; color:#e07a1f !important; border-radius:6px !important; text-transform:none !important; letter-spacing:0 !important; cursor:pointer; text-align:center; }
.pb-dob-add:hover { background:#e07a1f !important; color:#fff !important; }
@media (max-width:549px){ .pb-dob-g { grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>
<?php } );
