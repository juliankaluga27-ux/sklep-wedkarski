<?php
/**
 * Plugin Name: PB Fish – poprawki sklepu
 * Description: Zmiany wyglądu i działania sklepu pbfish.pl utrzymywane w repozytorium sklep-wedkarski (server/mu-plugins).
 */

defined( 'ABSPATH' ) || exit;

// Karta produktu: bez zakładek "Informacje dodatkowe" i "Opinie" (specyfikacja w opisie; opinie jako sekcja pod opisem – pbfish-opinie.php).
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	unset( $tabs['additional_information'], $tabs['reviews'] );
	return $tabs;
}, 98 );

// Opinie: tylko przez osobisty link z e-maila (mu-plugins/pbfish-opinie.php) – zwykły formularz komentarzy zamknięty (spam).
add_filter( 'comments_open', fn( $open, $post_id ) => get_post_type( $post_id ) === 'product' ? false : $open, 10, 2 );
// 2026-12-22 (decyzja właściciela): bez komentarzy także pod artykułami i stronami (nikt nie komentował, ryzyko spamu) – pytania przez Messenger/telefon/e-mail
add_filter( 'comments_open', fn( $open, $post_id ) => in_array( get_post_type( $post_id ), array( 'post', 'page' ), true ) ? false : $open, 11, 2 );
add_filter( 'pre_option_default_comment_status', fn() => 'closed' );
// 2026-12-22: bez pingbacków/trackbacków – sklep sam sobie je wysyłał przy linkach między artykułami („Pingback: …” pod wpisami, maile o komentarzu)
add_filter( 'pings_open', '__return_false' );
add_filter( 'pre_option_default_pingback_flag', fn() => '0' );
add_filter( 'pre_option_default_ping_status', fn() => 'closed' );
add_action( 'pre_ping', function ( &$links ) { $links = array(); } );
add_filter( 'xmlrpc_methods', function ( $m ) { unset( $m['pingback.ping'], $m['pingback.extensions.getPingbacks'] ); return $m; } );
add_filter( 'wp_headers', function ( $h ) { unset( $h['X-Pingback'] ); return $h; } );

// Znaczniki produktów nie są używane - nie pokazujemy ich i nie tworzymy stron /tag/.
add_action( 'template_redirect', function () {
	if ( is_product_tag() ) {
		wp_safe_redirect( wc_get_page_permalink( 'shop' ), 301 );
		exit;
	}
} );

// Własne style (miniatury bez przycinania, drobne poprawki wyglądu).
add_action( 'wp_head', function () {
	?>
	<style id="pbfish-css">
		/* Wyszukiwarka w nagłówku na komputerze: ok. 40% szersza (decyzja 2026-12-02) */
		@media (min-width:850px){ #masthead .header-search-form, #masthead .header-search-form .searchform-wrapper { width:380px; max-width:380px; } #masthead .header-search-form .search-field { width:100%; } }
		/* ===== Górna belka ===== */
		.pb-top { font-size:13px; letter-spacing:.2px; }
		.pb-top b { font-weight:700; color:#ffb877; }
		.pb-top i { font-style:normal; opacity:.5; margin:0 .6em; }
		.pb-top a { color:#fff; font-weight:600; }
		@media (max-width:849px){ .pb-hide-sm, #top-bar .flex-right { display:none; } .pb-top { font-size:12px; } }

		/* ===== Stopka ===== */
		.footer-widgets { font-size:15px; line-height:1.6; padding-top:44px; padding-bottom:28px; }
		.footer-widgets .widget-title { font-size:14px; letter-spacing:1px; margin-bottom:.4em; }
		.footer-widgets .is-divider { margin:.6em 0 1em; }
		.footer-widgets p { margin-bottom:.9em; }
		.footer-widgets a { color:#fff; opacity:.9; }
		.footer-widgets a:hover { opacity:1; color:#ffb877; }
		.pb-links { list-style:none; margin:0; padding:0; }
		.pb-links li { margin:0 0 .45em; padding:0; display:block; }
		.pb-muted { opacity:.65; font-size:.92em; }
		.absolute-footer { font-size:13px; padding:14px 0; }
		.absolute-footer .footer-primary { padding:6px 0; }
		.pb-pay { list-style:none; margin:0; padding:0; display:flex; flex-wrap:wrap; gap:6px; justify-content:flex-end; }
		.pb-pay li { margin:0; padding:3px 10px; border:1px solid rgba(255,255,255,.25); border-radius:4px; font-size:12px; font-weight:700; letter-spacing:.3px; color:#fff; }
		@media (max-width:849px){ .pb-pay { justify-content:center; } }

		/* ===== Strona kategorii / sklep ===== */
		.shop-page-title .page-title-inner { padding-top:18px; padding-bottom:6px; align-items:center; }
		.shop-page-title .breadcrumbs { font-size:13px; text-transform:none; letter-spacing:0; font-weight:400; color:#6b7c85; }
		.shop-page-title .breadcrumbs a { color:#6b7c85; }
		.shop-page-title .breadcrumbs a:hover { color:#0b4f6c; }
		.shop-page-title .breadcrumbs .divider { margin:0 .4em; opacity:.6; }
		.pb-cat-title { font-size:28px; line-height:1.2; margin:.25em 0 0; color:#13303d; text-transform:none; letter-spacing:0; }
		.woocommerce-result-count { font-size:14px; color:#6b7c85; margin-right:12px !important; }
		.woocommerce-ordering select { font-size:14px; height:40px; border-radius:6px; }
		/* Panel filtrów */
		#shop-sidebar .widget { margin-bottom:26px; }
		#shop-sidebar .widget-title { font-size:13px; letter-spacing:1px; color:#13303d; }
		#shop-sidebar .is-divider { margin:.5em 0 .8em; height:2px; max-width:24px; background:#e07a1f; opacity:1; }
		#shop-sidebar ul li { font-size:15px; }
		#shop-sidebar ul li a { padding:5px 0; color:#13303d; }
		#shop-sidebar ul li.current-cat > a, #shop-sidebar ul li.chosen > a { color:#0b4f6c; font-weight:700; }
		#shop-sidebar ul.children { margin-left:12px; border-left:1px solid #e3e9ee; }
		#shop-sidebar .count { font-size:12px; color:#8a9aa2; }
		#shop-sidebar .price_slider_amount { font-size:14px; }
		#shop-sidebar .price_slider_amount .button { background:#0b4f6c; border-radius:6px; font-size:12px; padding:0 14px; }
		/* filtr z jedną opcją niczego nie filtruje - ukryty */
		#shop-sidebar .widget_layered_nav:has(ul > li:only-child) { display:none; }
		/* Karty produktów */
		.product-small .category { font-size:11px; letter-spacing:.6px; color:#8a9aa2; }
		.product-small .name { font-size:15px; line-height:1.35; }
		.product-small .price { font-size:16px; font-weight:700; color:#13303d; }
		/* ===== Zamówienie (checkout) ===== */
		#apaczka_mp_geowidget_show_map { background:#e07a1f !important; color:#fff !important; box-shadow:none !important; border-radius:6px; font-size:15px !important; line-height:1.3 !important; padding:12px 22px !important; width:auto !important; height:auto !important; display:inline-block !important; text-transform:none; letter-spacing:0; margin:12px 0 0; }
		#apaczka_mp_geowidget_show_map:hover { background:#c9670f !important; }
		.wc-block-components-checkout-place-order-button { background:#e07a1f !important; color:#fff !important; font-size:16px; font-weight:700; min-height:52px; border-radius:6px; }
		.wc-block-components-checkout-place-order-button:hover { background:#c9670f !important; }
		/* ===== Lista produktów (kategorie, sklep) ===== */
		.pb-cat-head { display:flex; align-items:baseline; gap:10px; flex-wrap:wrap; }
		.pb-cat-count { font-size:14px; color:#6b7c85; font-weight:400; }
		.woocommerce-result-count { display:none !important; }
		/* Karty produktów: jasny kafelek pod zdjęciem (białe tło zdjęć znika), 2 linie nazwy, wyraźna cena */
		.product-small .box-image { background:#f3f6f8; border-radius:10px; overflow:hidden; }
		.product-small .box-image img { mix-blend-mode:multiply; background:transparent; padding:6%; transition:transform .25s; }
		.product-small:hover .box-image img { transform:scale(1.04); }
		.product-small .box-text { padding-top:12px; }
		.product-small .category { font-size:11px; letter-spacing:.8px; color:#e07a1f; opacity:1; margin-bottom:4px; }
		.product-small .name { font-size:15px; line-height:1.4; margin-bottom:6px; height:2.8em; overflow:hidden; } /* zawsze 2 linie */
		.product-small .name a { color:#13303d; -webkit-line-clamp:2; }
		.product-small .name a:hover { color:#0b4f6c; }
		.product-small .price { font-size:17px; font-weight:700; color:#13303d; }
		/* Filtry jako pola wyboru */
		#shop-sidebar .widget_layered_nav ul li { border:0; padding:0; }
		#shop-sidebar .widget_layered_nav ul li a { display:flex; align-items:center; gap:10px; padding:6px 0; font-size:14px; }
		#shop-sidebar .widget_layered_nav ul li a::before { content:""; width:18px; height:18px; flex:0 0 18px; border:1.5px solid #b8c5cc; border-radius:4px; background:#fff; }
		#shop-sidebar .widget_layered_nav ul li.chosen a::before { background:#0b4f6c url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M3 8l3 3 7-7' stroke='%23fff' stroke-width='2' fill='none'/%3E%3C/svg%3E") center/12px no-repeat; border-color:#0b4f6c; }
		#shop-sidebar .widget_layered_nav .count { margin-left:auto; }
		#shop-sidebar .widget { padding-bottom:18px; margin-bottom:18px; border-bottom:1px solid #e3e9ee; }
		@media (max-width:849px){
			.shop-page-title .page-title-inner { flex-direction:column; align-items:stretch; text-align:left; gap:10px; }
			.shop-page-title .page-title-inner > .flex-col { text-align:left; width:100%; }
			.shop-page-title .breadcrumbs { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
			.shop-page-title .page-title-inner, .shop-page-title .page-title-inner .flex-col, .shop-page-title .category-filtering, .pb-cat-title { text-align:left !important; }
			.shop-page-title .page-title-inner { padding-bottom:0; }
			.pb-cat-head { justify-content:flex-start; }
			.pb-cat-title { font-size:24px; }
			.shop-page-title .category-filtering { display:block; margin-top:8px; }
			.shop-page-title .filter-button { display:inline-flex; align-items:center; gap:6px; border:1px solid #d5dee4; border-radius:6px; padding:8px 14px; font-size:14px; text-transform:none; letter-spacing:0; }
			.woocommerce-ordering, .woocommerce-ordering select { width:100%; margin:0; }
		}
		/* Warianty: przyciski wagi, bez powtórzonej ceny pod przyciskami */
		.pb-od { font-size:.75em; font-weight:400; color:#6b7c85; }
		.product-info .variations { margin-bottom:10px; }
		.product-info .variations th.label { font-size:14px; font-weight:600; color:#13303d; padding-bottom:6px; }
		.product-info .woocommerce-variation-price { display:none; }
		.product-info .reset_variations { font-size:13px; }
		.product-info .ux-swatch--label { min-width:56px; height:40px; border-radius:6px; font-size:15px; font-weight:600; }
		.product-info .ux-swatch.selected { box-shadow:0 0 0 2px #0b4f6c; }
		.product-info form.variations_form.cart { display:block; }
		.product-info form.variations_form .woocommerce-variation-add-to-cart { display:flex; gap:10px; }
		/* Przyklejony pasek „Dodaj do koszyka”: tylko na telefonie i tablecie (na komputerze przycisk jest zawsze pod ręką) */
		@media (min-width:850px){ .sticky-add-to-cart-wrapper .sticky-add-to-cart, .sticky-add-to-cart--active { position:static !important; transform:none !important; box-shadow:none !important; background:transparent !important; padding:0 !important; } .sticky-add-to-cart__product { display:none !important; } }
		.pb-tylko-kurier { font-size:13px; color:#6b7c85; margin:0 0 8px; }
		/* GPSR */
		.pb-gpsr { font-size:14px; } .pb-gpsr th { width:32%; text-align:left; vertical-align:top; color:#6b7c85; font-weight:600; padding-right:14px; }
		/* Opis kategorii pod produktami i „Pasuje do tego produktu” */
		.pb-cat-opis { margin:30px 0 10px; padding:22px 26px; background:#f4f7f9; border:1px solid #e3e9ee; border-radius:10px; max-width:900px; font-size:15px; line-height:1.65; }
		.pb-cat-opis h2, .pb-cat-opis h3 { font-size:18px; margin:1em 0 .4em; } .pb-cat-opis > :first-child { margin-top:0; }
		.pb-cat-opis { position:relative; } .pb-cat-opis.pb-zwiniety { max-height:190px; overflow:hidden; }
		.pb-cat-opis.pb-zwiniety::after { content:""; position:absolute; left:0; right:0; bottom:0; height:80px; background:linear-gradient(rgba(244,247,249,0),#f4f7f9); }
		.pb-wiecej { margin:8px 0 20px; background:none; border:1px solid #0b4f6c; color:#0b4f6c; border-radius:6px; padding:8px 18px; font-size:14px; font-weight:600; text-transform:none; letter-spacing:0; cursor:pointer; }
		.pb-wiecej:hover { background:#0b4f6c; color:#fff; }
		.pb-pasuje { margin-top:28px; padding:20px 22px; border:1px solid #e3e9ee; border-radius:10px; background:#f9fbfc; }
		.pb-pasuje h3 { font-size:18px; margin:0 0 12px; display:block !important; }
		.pb-pasuje-g { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:18px; }
		.pb-pasuje h4 { font-size:14px; margin:0 0 6px; color:#13303d; }
		.pb-pasuje ul { list-style:none; margin:0; padding:0; } .pb-pasuje li { margin:0 0 6px !important; font-size:14px; display:flex; justify-content:space-between; gap:10px; }
		.pb-pasuje li span { color:#6b7c85; white-space:nowrap; }
		/* Poradnik: artykuł o wygodnej szerokości, bez pustego „przez” (autor) */
		.single-post .entry-content, .single-post .entry-header, .single-post .entry-image { max-width:780px; margin-left:auto; margin-right:auto; }
		.single-post .entry-content { font-size:17px; line-height:1.7; }
		.single-post .entry-content h2 { font-size:24px; margin-top:1.6em; }
		.single-post .entry-content table { font-size:15px; }
		.entry-meta .byline { display:none; }
		/* Nagłówek kategorii: okruszki po lewej; tytuł wyśrodkowany nad siatką, sortowanie po prawej w tym samym rzędzie */
		.shop-page-title .page-title-inner { padding-top:18px !important; padding-bottom:0 !important; }
		.shop-page-title .breadcrumbs { text-align:left; justify-content:flex-start; }
		.pb-lista-gora { display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:16px; margin:0 0 22px; }
		.pb-lista-gora .pb-cat-title { margin:0 !important; font-size:30px; text-align:center; grid-column:2; }
		.pb-lista-p { grid-column:3; justify-self:end; display:flex; align-items:center; gap:8px; }
		.pb-sort-l { font-size:14px; color:#6b7c85; margin:0; font-weight:400; }
		.pb-lista-p .woocommerce-ordering { margin:0 !important; } .pb-lista-p select { margin:0; height:38px; font-size:14px; min-width:190px; border-radius:6px; }
		@media (max-width:849px){ .shop-page-title + .row, .shop-page-title + div .row, .category-page-row { padding-top:6px !important; } .shop-page-title .page-title-inner { padding-bottom:0 !important; min-height:0 !important; } .pb-lista-gora { grid-template-columns:1fr; gap:10px; margin-top:4px; } .pb-lista-gora .pb-cat-title { grid-column:1; font-size:24px; text-align:center; } .pb-lista-p { grid-column:1; justify-self:stretch; } .pb-lista-p .woocommerce-ordering, .pb-lista-p select { flex:1; width:100%; } }
		/* ===== Strona produktu ===== */
		.pb-crumbs { padding:14px 0 0; }
		.pb-crumbs .breadcrumbs { font-size:13px; text-transform:none; letter-spacing:0; font-weight:400; color:#6b7c85; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin:0; }
		.pb-crumbs .breadcrumbs a { color:#6b7c85; }
		.pb-crumbs .breadcrumbs a:hover { color:#0b4f6c; }
		.pb-crumbs .sep { margin:0 .45em; opacity:.6; }
		.product-main { padding-top:16px; }
		.product-info { max-width:none; padding-left:clamp(16px,3vw,48px); }
		.pb-brand-l { margin-bottom:6px; line-height:0; } .pb-brand-logo { height:38px !important; width:auto !important; max-width:150px; object-fit:contain; display:inline-block; } .pb-marka-logo { display:block; height:60px; width:auto; max-width:200px; margin:0 auto 6px; object-fit:contain; }
		.pb-brand { font-size:12px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:#e07a1f; margin-bottom:4px; } .pb-brand a { color:inherit; } .pb-brand a:hover { text-decoration:underline; }
		.product-info .product-title { font-size:26px; line-height:1.25; font-weight:700; color:#13303d; margin-bottom:16px; }
		.product-info .product-title + .pb-subtitle { margin-top:-12px; }
		.pb-subtitle { font-size:15px; color:#6b7c85; margin:0 0 16px; }
		.product-info .price-wrapper { border-top:1px solid #e3e9ee; padding-top:12px; }
		.product-info .price-wrapper .price { font-size:30px; font-weight:800; color:#13303d; margin:4px 0 2px; }
		.product-info .price .woocommerce-Price-currencySymbol { font-size:inherit; vertical-align:baseline; top:0; margin-left:0; }
		.pb-stock { font-size:14px; font-weight:600; margin:6px 0 14px; }
		.pb-stock.in { color:#1e8449; }
		.pb-stock.out { color:#b03a2e; }
		.pb-specs { list-style:none; margin:0 0 20px; padding:0; border-top:1px solid #e3e9ee; }
		.pb-specs li, .pb-trust li { margin-left:0 !important; }
		.pb-specs li { display:flex; justify-content:space-between; gap:12px; margin:0; padding:8px 0; border-bottom:1px solid #e3e9ee; font-size:14px; }
		.pb-specs li span { color:#6b7c85; }
		.pb-specs li strong { color:#13303d; text-align:right; }
		.product-info form.cart { display:flex; gap:10px; align-items:stretch; margin-bottom:18px; }
		.product-info form.cart .quantity { margin:0; }
		.product-info form.cart .quantity .button { width:40px; }
		.product-info form.cart .quantity input.qty { width:48px; }
		.product-info form.cart .quantity input, .product-info form.cart .quantity .button { height:52px; }
		.product-info .single_add_to_cart_button { flex:1; height:52px; margin:0 !important; border-radius:6px; font-size:16px; letter-spacing:.3px; }
		.pb-trust { list-style:none; margin:0 0 14px; padding:14px 16px; background:#f4f7f9; border-radius:8px; }
		.pb-trust li { margin:0; padding:3px 0 3px 22px; font-size:14px; position:relative; color:#13303d; }
		.pb-trust li::before { content:"✓"; position:absolute; left:0; color:#1e8449; font-weight:700; }
		.pb-sku { font-size:12px; color:#8a9aa2; margin:0 0 10px; }
		.product-info .social-icons { margin-top:4px; }
		/* Bez komunikatu WooCommerce o stanie („W magazynie”) - dostępność pokazuje nasz wiersz pod ceną; „Brak w magazynie” zostaje */
		.product-info .stock.in-stock, .product-info .stock.available-on-backorder { display:none; }
		/* Opis: bez powtórzonego tytułu na początku, czytelna szerokość */
		.woocommerce-Tabs-panel--description > h2:first-child { display:none; }
		.woocommerce-Tabs-panel--description { font-size:16px; line-height:1.65; } /* pełna szerokość: jak zdjęcia + koszyk */
		/* Specyfikacja w opisie: karta z nazwą parametru (szara) i wartością (pogrubiona), krój jak reszta strony */
		.woocommerce-Tabs-panel--description table { width:100%; max-width:720px; border:1px solid #e3e9ee; border-radius:10px; border-collapse:separate; border-spacing:0; overflow:hidden; margin:10px 0 24px; font-size:15px; }
		.woocommerce-Tabs-panel--description table td, .woocommerce-Tabs-panel--description table th { padding:11px 16px; border:0; border-bottom:1px solid #e3e9ee; color:#13303d; font-family:inherit; text-transform:none; letter-spacing:0; vertical-align:top; }
		.woocommerce-Tabs-panel--description table tr:last-child td { border-bottom:0; }
		.woocommerce-Tabs-panel--description table tr:nth-child(odd) td { background:#f6f9fb; }
		.woocommerce-Tabs-panel--description table td:first-child { width:38%; color:#5d6f78; font-weight:400; }
		.woocommerce-Tabs-panel--description table td:first-child strong { font-weight:400; }
		.woocommerce-Tabs-panel--description table td:last-child:not(:first-child) { font-weight:600; }
		.pb-pasuje { max-width:none; }
		.pb-pasuje li { display:flex !important; align-items:center; gap:10px; } .pb-pasuje li .pb-pz-i img { width:56px; height:56px; object-fit:contain; background:#fff; border-radius:6px; display:block; } .pb-pasuje li .pb-pz-n { flex:1; } .pb-pasuje li > span { white-space:nowrap; }
		/* Baner zgód (Complianz): mniejszy, zwarty */
		.cmplz-cookiebanner { padding:14px 16px !important; grid-row-gap:8px !important; row-gap:8px !important; box-shadow:0 6px 24px rgba(11,79,108,.18) !important; }
		.cmplz-cookiebanner .cmplz-header { font-size:14px; font-weight:700; }
		.cmplz-cookiebanner .cmplz-message { font-size:12.5px; line-height:1.45; margin:0 !important; }
		.cmplz-cookiebanner .cmplz-buttons { gap:6px !important; }
		.cmplz-cookiebanner .cmplz-buttons .cmplz-btn { height:36px !important; min-height:0 !important; padding:4px 10px !important; font-size:13px !important; font-weight:600 !important; text-transform:none !important; letter-spacing:0 !important; }
		.cmplz-cookiebanner .cmplz-documents, .cmplz-cookiebanner .cmplz-links { font-size:12px; margin:0 !important; }
		/* zgoda (2026-12-10): „Akceptuję wszystkie” pierwszy i wyróżniony; „Odrzuć” i „Ustawienia” nadal widoczne na pierwszej warstwie (RODO) */
		.cmplz-cookiebanner .cmplz-buttons .cmplz-accept { order:-1; font-size:14px !important; font-weight:700 !important; box-shadow:0 2px 8px rgba(224,122,31,.35); }
		.cmplz-cookiebanner .cmplz-buttons .cmplz-deny, .cmplz-cookiebanner .cmplz-buttons .cmplz-view-preferences, .cmplz-cookiebanner .cmplz-buttons .cmplz-save-preferences { font-weight:500 !important; }
		/* 2026-12-11: na komputerze „Akceptuję wszystkie” ucinało się w 1/3 rzędu – jak na telefonie: zgoda na całą szerokość, Odrzuć + Ustawienia pod spodem */
		.cmplz-cookiebanner .cmplz-buttons .cmplz-btn { white-space:nowrap !important; overflow:visible !important; text-overflow:clip !important; }
		@media (min-width:769px){ .cmplz-cookiebanner .cmplz-buttons { flex-direction:row !important; flex-wrap:wrap !important; } .cmplz-cookiebanner .cmplz-buttons .cmplz-btn { flex:1 1 0 !important; width:auto !important; min-width:0 !important; margin:0 !important; } .cmplz-cookiebanner .cmplz-buttons .cmplz-accept { flex:1 1 100% !important; height:40px !important; } }
		@media (max-width:768px){ .cmplz-cookiebanner { padding:12px !important; } .cmplz-cookiebanner .cmplz-message { font-size:12px; } .cmplz-cookiebanner .cmplz-buttons { flex-direction:row !important; flex-wrap:wrap !important; } .cmplz-cookiebanner .cmplz-buttons .cmplz-btn { flex:1 1 0 !important; width:auto !important; min-width:0 !important; margin:0 !important; padding:4px 6px !important; } .cmplz-cookiebanner .cmplz-buttons .cmplz-accept { flex:1 1 100% !important; height:42px !important; } }
		/* 2026-12-18: baner niski – bez pustego nagłówka (✕ w rogu), tekst 2 linie, 3 przyciski w jednym rzędzie; komputer: pasek na dole */
		.cmplz-cookiebanner .cmplz-header { position:absolute !important; top:6px; right:6px; width:auto !important; margin:0 !important; padding:0 !important; height:auto !important; min-height:0 !important; }
		.cmplz-cookiebanner .cmplz-header .cmplz-logo, .cmplz-cookiebanner .cmplz-header .cmplz-title { display:none !important; }
		.cmplz-cookiebanner .cmplz-close { width:28px !important; height:28px !important; }
		.cmplz-cookiebanner .cmplz-body, .cmplz-cookiebanner .cmplz-message { padding-right:30px !important; }
		.cmplz-cookiebanner .cmplz-buttons { flex-direction:row !important; flex-wrap:nowrap !important; }
		.cmplz-cookiebanner .cmplz-buttons .cmplz-btn { flex:1 1 0 !important; width:auto !important; min-width:0 !important; margin:0 !important; height:40px !important; }
		.cmplz-cookiebanner .cmplz-buttons .cmplz-accept { flex:1.4 1 0 !important; height:40px !important; }
		@media (min-width:769px){ .cmplz-cookiebanner.cmplz-bottom.cmplz-show { left:50% !important; right:auto !important; transform:translateX(-50%) !important; width:min(980px, calc(100% - 32px)) !important; max-width:none !important; bottom:12px !important; display:grid !important; grid-template-columns:1fr auto !important; align-items:center !important; column-gap:18px !important; padding:12px 50px 12px 18px !important; }
			.cmplz-cookiebanner.cmplz-bottom .cmplz-body { grid-column:1; } .cmplz-cookiebanner.cmplz-bottom .cmplz-buttons { grid-column:2; grid-row:1 / span 3; width:420px !important; } .cmplz-cookiebanner.cmplz-bottom .cmplz-links, .cmplz-cookiebanner.cmplz-bottom .cmplz-documents { grid-column:1; } .cmplz-cookiebanner.cmplz-bottom .cmplz-divider { display:none !important; }
			.cmplz-cookiebanner.cmplz-bottom.cmplz-show { padding:8px 48px 8px 18px !important; row-gap:2px !important; grid-row-gap:2px !important; } .cmplz-cookiebanner.cmplz-bottom .cmplz-body, .cmplz-cookiebanner.cmplz-bottom .cmplz-message, .cmplz-cookiebanner.cmplz-bottom .cmplz-links, .cmplz-cookiebanner.cmplz-bottom .cmplz-documents { margin:0 !important; padding-top:0 !important; padding-bottom:0 !important; min-height:0 !important; } .cmplz-cookiebanner.cmplz-bottom .cmplz-header { top:50% !important; transform:translateY(-50%); } }
		@media (max-width:768px){ .cmplz-cookiebanner .cmplz-links, .cmplz-cookiebanner .cmplz-documents { margin-top:-4px !important; } .cmplz-cookiebanner .cmplz-message { line-height:1.4 !important; } }
		/* Strona główna: na telefonie 4 produkty na sekcję (2 × 2) + przycisk „Zobacz wszystkie”; komputer i tablet 4 × 2 */
		@media (max-width:549px){ .pb-home-prod > .col:nth-child(n+5) { display:none !important; } .pb-home-wiecej { display:block !important; width:calc(100% - 20px) !important; margin:4px 10px 26px !important; } }
		/* Koszyk i zamówienie: większa, czytelniejsza czcionka */
		.wc-block-checkout, .wc-block-cart { font-size:16px; }
		.wc-block-checkout .wc-block-components-text-input input, .wc-block-checkout .wc-block-components-combobox input, .wc-block-checkout select, .wc-block-checkout textarea { font-size:17px !important; }
		.wc-block-checkout .wc-block-components-text-input label, .wc-block-checkout .wc-block-components-combobox label { font-size:16px; }
		.wc-block-checkout .wc-block-components-checkout-step__title, .wc-block-checkout .wc-block-components-title { font-size:22px !important; font-weight:600; }
		.wc-block-checkout .wc-block-components-radio-control__label, .wc-block-checkout .wc-block-components-radio-control__secondary-label, .wc-block-checkout .wc-block-components-checkbox__label { font-size:16px !important; }
		.wc-block-checkout .wc-block-components-radio-control__description, .wc-block-checkout .wc-block-components-checkout-step__description, .wc-block-checkout .wc-block-checkout__guest-checkout-notice, .wc-block-checkout .wc-block-checkout__terms { font-size:15px !important; }
		.wc-block-checkout .wc-block-components-order-summary-item, .wc-block-checkout .wc-block-components-totals-item, .wc-block-cart .wc-block-components-totals-item { font-size:16px !important; }
		.wc-block-checkout .wc-block-components-order-summary-item__description { font-size:13px; }
		.wc-block-checkout .wc-block-components-totals-footer-item .wc-block-components-totals-item__label, .wc-block-checkout .wc-block-components-totals-footer-item .wc-block-components-totals-item__value { font-size:22px !important; font-weight:700; }
		.wc-block-checkout .wc-block-components-checkout-place-order-button { font-size:18px; min-height:56px; }
		.woocommerce-Tabs-panel--description h2, .woocommerce-Tabs-panel--description h3 { font-size:19px; margin-top:1.4em; }
		@media (max-width:549px){ .product-info .product-title { font-size:21px; } .product-info .price-wrapper .price { font-size:26px; } .pb-crumbs { padding-top:10px; } }
		/* Miniatury produktów: całe zdjęcie w kwadracie, bez ucinania */
		.product-small .box-image img { width:100%; aspect-ratio:1/1; height:auto !important; object-fit:contain; background:#fff; }
		/* Kafelki kategorii */
		.box-category { border:1px solid #e3e9ee; border-radius:8px; overflow:hidden; background:#fff; transition:box-shadow .2s, border-color .2s; }
		.box-category:hover { border-color:#0b4f6c; box-shadow:0 6px 18px rgba(11,79,108,.15); }
		.box-category .box-image { background:#fff; }
		.box-category .box-image img { aspect-ratio:1/1; height:auto !important; object-fit:contain; padding:8px; }
		.box-category .box-image .overlay, .box-category .box-image .image-overlay { display:none; }
		.box-category .box-text { background:#f4f7f9; padding:10px 6px !important; min-height:5.2em; display:flex; flex-direction:column; justify-content:center; }
		.box-category .box-text h5, .box-category .header-title { color:#0b4f6c !important; font-weight:700; letter-spacing:.5px; text-shadow:none; }
		.box-category .count { color:#e07a1f; opacity:1; font-size:.8em; }
		/* Nazwy produktów na liście: max 3 linie */
		.product-small .name a { display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
		/* Ukrycie "Znaczniki:" na karcie produktu */
		.product_meta .tagged_as { display:none; }
		/* Pasek z zaletami */
		.pbfish-trust p { line-height:1.4; }
		/* Strony prawne: czytelna szerokość tekstu */
		.page-template-default .entry-content h2 { margin-top:1.6em; font-size:1.25em; }
		.page-template-default .entry-content table { font-size:.92em; }
	</style>
	<?php
} );

// Kurier za pobraniem = tylko płatność przy odbiorze (inne metody ukryte).
// Identyfikatory metod zapisuje server/setup/shipping.php w opcji pbfish_shipping_ids.
add_filter( 'woocommerce_available_payment_gateways', function ( $gateways ) {
	if ( is_admin() || ! function_exists( 'WC' ) || ! WC()->session ) return $gateways;
	$ids    = get_option( 'pbfish_shipping_ids', array() );
	$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
	if ( empty( $ids['pobranie'] ) || ! in_array( 'flat_rate:' . $ids['pobranie'], $chosen, true ) ) return $gateways;
	return isset( $gateways['cod'] ) ? array( 'cod' => $gateways['cod'] ) : $gateways;
} );

// Strona kategorii: wyraźny tytuł (H1) pod okruszkami zamiast samych dużych okruszków.
// Nagłówek kategorii: okruszki w nagłówku (lewa), tytuł i sortowanie nad siatką produktów (tytuł wyśrodkowany względem kolumn).
add_action( 'wp', function () {
	if ( ! function_exists( 'is_product_category' ) || ! ( is_product_category() || is_shop() || is_tax( 'product_brand' ) ) ) return;
	remove_action( 'flatsome_category_title_alt', 'flatsome_woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', function () {
		$logo = is_tax( 'product_brand' ) ? (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true ) : 0; // strona marki: logo nad tytułem
		echo '<div class="pb-lista-gora"><span class="pb-lista-l"></span><h1 class="pb-cat-title">' . ( $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'class' => 'pb-marka-logo', 'alt' => woocommerce_page_title( false ), 'loading' => 'eager' ) ) : '' ) . esc_html( woocommerce_page_title( false ) ) . '</h1><div class="pb-lista-p"><label class="pb-sort-l" for="pb-sort">Sortuj:</label>';
		woocommerce_catalog_ordering();
		echo '</div></div>';
	}, 5 );
} );
// Czytelne nazwy sortowania; bez „wg ocen” (opinie wyłączone)
add_filter( 'woocommerce_catalog_orderby', function ( $o ) {
	return array( 'menu_order' => 'Polecane', 'popularity' => 'Najpopularniejsze', 'date' => 'Najnowsze', 'price' => 'Cena: od najniższej', 'price-desc' => 'Cena: od najwyższej' );
} );

// Karty produktów: krótka nazwa (do „ – ”), pełna w atrybucie title i w adresie/SEO.
function woocommerce_template_loop_product_title() {
	$full  = get_the_title();
	$short = preg_split( '/\s+[–-]\s+/u', $full, 2 )[0];
	$short = preg_replace( '/\s(podlodowa|podlodowy|podlodowe)\b/u', '', $short ); // kontekst daje kategoria
	// kafelek: najpierw KOLOR, potem waga/długość – przy ucięciu do 2 linii kolor zostaje widoczny (2026-12-11)
	$short = preg_replace( '/^(.+?)\s(\d+(?:,\d+)?\s?g(?:\s?\/\s?\d+(?:,\d+)?\s?mm)?)\s(\D.*)$/u', '$1 $3 $2', $short );
	// marka jest już nad nazwą (pomarańczowy napis) – na kafelku jej nie powtarzamy, żeby zmieścił się kolor (2026-12-11)
	global $product;
	$marka = $product instanceof WC_Product ? trim( (string) $product->get_attribute( 'pa_marka' ) ) : '';
	if ( $marka && false === strpos( $marka, ',' ) ) $short = trim( preg_replace( '/\s+/u', ' ', str_replace( ' ' . $marka . ' ', ' ', ' ' . $short . ' ' ) ) );
	echo '<p class="name product-title woocommerce-loop-product__title">';
	woocommerce_template_loop_product_link_open();
	echo esc_html( $short );
	woocommerce_template_loop_product_link_close();
	echo '</p>';
}
// Zamiast nazwy kategorii nad nazwą (powtarza nagłówek) - marka.
add_filter( 'flatsome_woocommerce_shop_loop_category', function ( $cat, $product ) {
	$b = $product ? $product->get_attribute( 'pa_marka' ) : '';
	return $b !== '' ? $b : $cat;
}, 10, 2 );

// ===== Strona produktu (układ wg dobrych praktyk e-commerce, 2026-12-01) =====
// Kolejność w prawej kolumnie: marka → krótka nazwa (H1) + podtytuł → cena → parametry → koszyk → dostawa/zwroty → kod.
add_action( 'wp', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
	remove_action( 'woocommerce_single_product_summary', 'flatsome_woocommerce_product_breadcrumb', 0 ); // okruszki nad całą stroną
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );  // krótki opis zbędny
	add_action( 'woocommerce_single_product_summary', 'pbfish_product_title', 5 );
	add_action( 'woocommerce_single_product_summary', 'pbfish_product_specs', 15 );
	add_action( 'woocommerce_single_product_summary', 'pbfish_product_trust', 35 );
	add_action( 'woocommerce_before_single_product', 'pbfish_product_breadcrumbs', 5 );
} );

function pbfish_attr( $product, $tax ) {
	$v = $product->get_attribute( $tax );
	return $v !== '' ? $v : null;
}

function pbfish_product_breadcrumbs() {
	echo '<div class="pb-crumbs">';
	woocommerce_breadcrumb( array( 'delimiter' => '<span class="sep">/</span>', 'wrap_before' => '<nav class="woocommerce-breadcrumb breadcrumbs">', 'wrap_after' => '</nav>' ) );
	echo '</div>';
}

// Nazwa w sklepie bywa długa (SEO): "Balansówka … NA – na okonia, sandacza i szczupaka".
// H1 = część przed " – ", reszta jako podtytuł. Tytuł strony (SEO) i listy produktów bez zmian.
function pbfish_product_title() {
	global $product;
	$name  = get_the_title();
	$parts = preg_split( '/\s+[–-]\s+/u', $name, 2 );
	$brand = pbfish_attr( $product, 'pa_marka' );
	if ( $brand ) {
		$bt = get_term_by( 'name', $brand, 'product_brand' );
		$logo = $bt ? (int) get_term_meta( $bt->term_id, 'thumbnail_id', true ) : 0; // logo marki (Produkty → Marki), 2026-12-10
		$tresc = $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'class' => 'pb-brand-logo', 'alt' => $brand, 'loading' => 'eager' ) ) : esc_html( $brand );
		echo '<div class="pb-brand' . ( $logo ? ' pb-brand-l' : '' ) . '">' . ( $bt ? '<a href="' . esc_url( get_term_link( $bt ) ) . '" title="Wszystkie produkty ' . esc_attr( $brand ) . '">' . $tresc . '</a>' : $tresc ) . '</div>';
	}
	echo '<h1 class="product-title product_title entry-title">' . esc_html( $parts[0] ) . '</h1>';
	// Podtytuł: pole „Podtytuł” w edycji produktu; puste = część nazwy po „ – ”; „-” = bez podtytułu.
	$sub = trim( (string) get_post_meta( $product->get_id(), '_pb_podtytul', true ) );
	if ( $sub === '' && ! empty( $parts[1] ) ) $sub = mb_strtoupper( mb_substr( $parts[1], 0, 1 ) ) . mb_substr( $parts[1], 1 );
	if ( $sub !== '' && $sub !== '-' ) echo '<p class="pb-subtitle">' . esc_html( $sub ) . '</p>';
}

function pbfish_product_specs() {
	global $product;
	$rows = array();
	foreach ( array( 'pa_model' => 'Model', 'pa_waga' => 'Waga', 'pa_dlugosc' => 'Długość', 'pa_kolor' => 'Kolor', 'pa_metoda' => 'Metoda' ) as $tax => $label ) {
		$v = pbfish_attr( $product, $tax );
		if ( $v ) $rows[] = '<li><span>' . $label . '</span><strong data-pb="' . $tax . '" data-pb-all="' . esc_attr( $v ) . '">' . esc_html( $v ) . '</strong></li>';
	}
	echo $product->is_in_stock() ? pbfish_stock_html( $product ) : '<p class="pb-stock out">● Chwilowo niedostępny</p>' . pbfish_wyprzedany_box( $product );
	if ( $rows ) echo '<ul class="pb-specs">' . implode( '', $rows ) . '</ul>';
}
/** Komunikat dostępności (produkt dostępny) – karta i wybrany wariant (podmieniany skryptem). */
function pbfish_stock_html( $p ) {
	$przed = function_exists( 'pbfish_przed_dni' ) ? pbfish_przed_dni( $p ) : 0;
	if ( $przed ) return '<p class="pb-stock pre">● ' . esc_html( pbfish_przed_tekst( $przed ) ) . '</p>';
	$dop = '';
	if ( function_exists( 'pbfish_w_drodze' ) && pbfish_w_drodze( $p ) && $p->get_stock_quantity() > 0 ) $dop = 'od ręki: ' . (int) $p->get_stock_quantity() . ' szt., kolejne w drodze';
	elseif ( $p->is_type( 'variable' ) && function_exists( 'pbfish_warianty_przed' ) && ( $s = pbfish_warianty_przed( $p ) ) && $s['jakies'] ) $dop = 'niektóre wagi w drodze – wysyłka do ' . $s['max'] . ' dni';
	return '<p class="pb-stock in">● Dostępny – wysyłka w 24 h' . ( $dop ? ' <small style="font-weight:400;color:#5d6f78">(' . $dop . ')</small>' : '' ) . '</p>';
}
/** Punkt o czasie wysyłki w ramce zaufania. */
function pbfish_wysylka_li( $p ) {
	$d = function_exists( 'pbfish_przed_dni' ) ? pbfish_przed_dni( $p ) : 0;
	return $d ? '<li class="pb-wys"><b>Wysyłka do ' . $d . ' dni</b> (przedsprzedaż – towar w drodze)</li>' : '<li class="pb-wys"><b>Wysyłka w 24 h</b> w dni robocze</li>';
}

function pbfish_product_trust() {
	global $product;
	if ( (int) $product->get_meta( '_pb_paczka' ) > 64 ) echo '<p class="pb-tylko-kurier">Ta wędka nie mieści się w Paczkomacie – wysyłamy ją Kurierem InPost.</p>';
	echo '<ul class="pb-trust">'
		. ( function_exists( 'pbfish_swieta_li' ) ? pbfish_swieta_li( $product ) : '' )
		. '<li><b>Darmowa dostawa od ' . (int) get_option( 'pbfish_darmowa_od', 199 ) . ' zł</b> (Paczkomat, Kurier)</li>'
		. '<li>Paczkomat 15 zł · Kurier 17 zł · Pobranie 20 zł</li>'
		. pbfish_wysylka_li( $product )
		. '<li><b>14 dni na zwrot</b> bez podawania przyczyny</li>'
		. '</ul>';
	// Produkt z wariantami: kod wybranej wagi (podmieniany skryptem po wyborze wariantu)
	$sku = $product->get_sku();
	if ( ! $sku && $product->is_type( 'variable' ) ) {
		$def = $product->get_default_attributes();
		foreach ( $product->get_children() as $cid ) {
			$c = wc_get_product( $cid );
			if ( $c && ( ! $def || $c->get_attributes() == $def ) ) { $sku = $c->get_sku(); break; }
		}
	}
	if ( $sku ) echo '<p class="pb-sku">Kod produktu: <span class="pb-sku-val">' . esc_html( $sku ) . '</span></p>';
}

// Pole „Podtytuł na karcie produktu” w Produkty → Edytuj → Dane produktu → Ogólne.
add_action( 'woocommerce_product_options_general_product_data', function () {
	woocommerce_wp_text_input( array(
		'id'          => '_pb_podtytul',
		'label'       => 'Podtytuł na karcie produktu',
		'placeholder' => 'puste = tekst z nazwy po „ – ”',
		'desc_tip'    => true,
		'description' => 'Szary tekst pod nazwą produktu. Puste: część nazwy po myślniku. Wpisz „-”, aby nie pokazywać podtytułu.',
	) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( isset( $_POST['_pb_podtytul'] ) ) $product->update_meta_data( '_pb_podtytul', sanitize_text_field( wp_unslash( $_POST['_pb_podtytul'] ) ) );
} );

// ===== Produkty z wariantem wagi =====
// Lista produktów: „od 14,90 zł” zamiast „14,90 zł – 19,90 zł”.
add_filter( 'woocommerce_variable_price_html', function ( $html, $product ) {
	$min = $product->get_variation_price( 'min', true );
	$max = $product->get_variation_price( 'max', true );
	if ( $min == $max ) return wc_price( $min );
	return '<span class="pb-od">od</span> ' . wc_price( $min );
}, 10, 2 );
// Dane wariantu dla parametrów na karcie produktu.
add_filter( 'woocommerce_available_variation', function ( $data, $product, $variation ) {
	$data['pb_waga']    = $variation->get_meta( '_pb_waga' );
	$data['pb_dlugosc'] = $variation->get_meta( '_pb_dlugosc' );
	if ( $variation->is_in_stock() ) { $data['pb_stock'] = pbfish_stock_html( $variation ); $data['pb_wys'] = pbfish_wysylka_li( $variation ); }
	else $data['pb_stock'] = '<p class="pb-stock out">● Ta waga chwilowo niedostępna</p>';
	return $data;
}, 10, 3 );
// Po wyborze wagi: cena u góry i parametry (waga, długość) pokazują wybrany wariant.
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return; ?>
<script>
jQuery(function($){
	var $price = $('.product-info .price-wrapper .price').first(), orig = $price.html();
	var $st = $('.pb-stock').first(), st0 = $st.prop('outerHTML'), $wy = $('.pb-wys').first(), wy0 = $wy.prop('outerHTML');
	function swap(v, h){ if (!h) return; var $n = $(h); v.replaceWith($n); return $n; }
	function set(k, v){ var $c = $('[data-pb="'+k+'"]'); if ($c.length) $c.text(v || $c.data('pb-all')); }
	$('form.variations_form').on('found_variation', function(e, v){
		if (v.price_html) $price.html($(v.price_html).html() || v.price_html);
		set('pa_waga', v.pb_waga); set('pa_dlugosc', v.pb_dlugosc);
		if (v.sku) $('.pb-sku-val').text(v.sku);
		if (v.pb_stock && $st.length) $st = swap($st, v.pb_stock);
		if (v.pb_wys && $wy.length) $wy = swap($wy, v.pb_wys);
	}).on('reset_data', function(){ $price.html(orig); set('pa_waga'); set('pa_dlugosc');
		if ($st.length) $st = swap($st, st0); if ($wy.length) $wy = swap($wy, wy0); });
});
</script>
<?php } );

// Przynęty (balansówki, blaszki, VIB): bez filtra ceny - ceny 15-25 zł, filtr nic nie wnosi.
add_filter( 'sidebars_widgets', function ( $sb ) {
	if ( is_admin() || empty( $sb['shop-sidebar'] ) || ! function_exists( 'is_product_category' ) ) return $sb;
	if ( is_product_category( array( 'balansowki', 'blachy-podlodowe', 'przynety-vib' ) ) ) {
		$sb['shop-sidebar'] = array_values( array_filter( $sb['shop-sidebar'], function ( $w ) { return strpos( $w, 'woocommerce_price_filter' ) !== 0; } ) );
	}
	return $sb;
} );

// Wyszukiwarka sklepu: także po kodzie produktu (SKU), łącznie z kodami wariantów (wynik = produkt główny).
add_filter( 'posts_search', function ( $search, $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) return $search;
	$term = trim( (string) $q->get( 's' ) );
	if ( strlen( $term ) < 3 ) return $search;
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT DISTINCT IF(p.post_type = 'product_variation', p.post_parent, p.ID) FROM {$wpdb->postmeta} m
		 JOIN {$wpdb->posts} p ON p.ID = m.post_id
		 WHERE m.meta_key = '_sku' AND m.meta_value LIKE %s AND p.post_type IN ('product','product_variation')",
		'%' . $wpdb->esc_like( $term ) . '%' ) );
	if ( ! $ids || ! $search ) return $search;
	return preg_replace( '/^\s*AND\s*\(/', " AND ( {$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') OR (', $search, 1 ) . ')';
}, 10, 2 );
// Podpowiedzi wyszukiwarki (Flatsome): kod produktu „zawiera” zamiast „równa się” (np. BL-SW07 → wszystkie blaszki Swing).
add_filter( 'flatsome_ajax_search_products_by_sku_search_meta_query_args', function ( $args ) {
	$args['compare'] = 'LIKE';
	return $args;
} );

// ===== SEO: strony filtrów i sortowania bez indeksowania (noindex, follow) =====
function pbfish_url_filtra() {
	foreach ( array_keys( $_GET ) as $k ) if ( strpos( $k, 'filter_' ) === 0 || strpos( $k, 'pa_' ) === 0 || in_array( $k, array( 'min_price', 'max_price', 'orderby', 'query_type_waga', 'rating_filter' ), true ) ) return true;
	return false;
}
add_filter( 'rank_math/frontend/robots', function ( $r ) { if ( pbfish_url_filtra() ) { $r['index'] = 'noindex'; $r['follow'] = 'follow'; } return $r; } );
add_filter( 'wp_robots', function ( $r ) { if ( pbfish_url_filtra() ) { $r['noindex'] = true; $r['follow'] = true; unset( $r['index'] ); } return $r; } );

// ===== Pudełka: stały adres /kategoria/pudelka-wedkarskie/ (zaindeksowany przed przeniesieniem pod Akcesoria, 2026-12-07) =====
add_filter( 'term_link', function ( $url, $term, $tax ) {
	return ( 'product_cat' === $tax && 'pudelka-wedkarskie' === $term->slug ) ? home_url( '/kategoria/pudelka-wedkarskie/' ) : $url;
}, 10, 3 );
add_action( 'template_redirect', function () { // wersja z rodzicem → 301 na stały adres
	if ( strpos( $_SERVER['REQUEST_URI'] ?? '', '/kategoria/akcesoria-wedkarskie/pudelka-wedkarskie/' ) === 0 ) {
		wp_safe_redirect( home_url( '/kategoria' . substr( $_SERVER['REQUEST_URI'], strlen( '/kategoria/akcesoria-wedkarskie' ) ) ), 301 ); exit;
	}
} );

// ===== GPSR: zakładka „Bezpieczeństwo produktu” (rozporządzenie UE 2023/988) =====
// Producent wg marki (pa_marka). Ostrzeżenia wg kategorii. Kontakt w sprawach bezpieczeństwa: sprzedawca.
function pbfish_gpsr( $product ) {
	$PRODUCENCI = array(
		'Iron Wolf' => 'UAB Iron Wolf, Gėlių g. 2, 14184 Avižieniai, rej. wileński, Litwa, e-mail: info@straideris.lt',
		'Larus'     => 'UAB „Caputis”, V. Maciulevičiaus g. 51, 04310 Wilno, Litwa, tel. +370 607 59189, e-mail: info@larus.lt',
		'Fish2Fish' => 'Fish2Fish, 139 Wilbraham Road, M14 7DS Manchester, Wielka Brytania',
		// 2026-12-10, zatwierdzone przez właściciela: Lucky John = marka Salmo Group; sprzedawca z proformy (także Norfin) – SIA Lucky John Europe
		'Lucky John' => 'SIA „Lucky John Europe” (Salmo Group), Skandu iela 7, LV-1067 Ryga, Łotwa, e-mail: salmo@salmo.lv',
		'Norfin'     => 'Dystrybutor w UE: SIA „Lucky John Europe” (Salmo Group), Skandu iela 7, LV-1067 Ryga, Łotwa, e-mail: info@norfin.eu',
	);
	$OSTRZEZENIA = array(
		'balansowki'           => 'Produkt zawiera ostre haki. Zachowaj ostrożność przy zakładaniu, zdejmowaniu i przechowywaniu przynęty.',
		'blachy-podlodowe'     => 'Produkt zawiera ostre haki. Zachowaj ostrożność przy zakładaniu, zdejmowaniu i przechowywaniu przynęty.',
		'przynety-vib'         => 'Produkt zawiera ostre haki. Zachowaj ostrożność przy zakładaniu, zdejmowaniu i przechowywaniu przynęty.',
		'wedki-podlodowe'      => 'Wędka z włókna węglowego przewodzi prąd – nie używaj jej w pobliżu linii energetycznych ani podczas burzy.',
		'kolowrotki-podlodowe' => 'Zawiera małe elementy, które mogą zostać połknięte.',
		'zestawy-podlodowe'    => 'Produkt zawiera ostre haki. Zachowaj ostrożność przy zakładaniu, zdejmowaniu i przechowywaniu przynęty.', // fabryczne zestawy z przynętą (2026-12-10); ten sam tekst co przynęty – bez powtórzeń
		'noze-do-swidrow'      => 'Ostrza są bardzo ostre – montuj, ostrz i przechowuj je w rękawicach ochronnych, z założoną osłoną. Zawiera małe elementy (śruby), które mogą zostać połknięte.',
	);
	$marka = $product->get_attribute( 'pa_marka' );
	$ostrz = array();
	foreach ( $OSTRZEZENIA as $slug => $t ) if ( has_term( $slug, 'product_cat', $product->get_id() ) ) $ostrz[] = $t;
	$ostrz[] = 'Produkt nie jest zabawką. Przechowuj poza zasięgiem dzieci.';
	$marki = array_filter( array_map( 'trim', explode( ',', (string) $marka ) ) );
	if ( function_exists( 'pbfish_zestaw_skladniki' ) && ( $sk = pbfish_zestaw_skladniki( $product ) ) ) { // zestaw: marki i ostrzeżenia składników
		foreach ( $sk as list( $s, $ile ) ) {
			$pid = $s->is_type( 'variation' ) ? $s->get_parent_id() : $s->get_id(); $sp = wc_get_product( $pid );
			if ( $sp && $sp->get_attribute( 'pa_marka' ) ) $marki[] = $sp->get_attribute( 'pa_marka' );
			foreach ( $OSTRZEZENIA as $slug => $t ) if ( has_term( $slug, 'product_cat', $pid ) ) $ostrz[] = $t;
		}
	}
	$marki = array_values( array_unique( $marki ) );
	// 2026-12-28: produkt bez marki (np. waga SVA-HP40) – podmiot odpowiedzialny i dodatkowe ostrzeżenie z meta produktu
	$gp = (string) $product->get_meta( '_pb_gpsr_producent' ); $go = (string) $product->get_meta( '_pb_gpsr_ostrzezenie' );
	if ( $go !== '' ) array_unshift( $ostrz, $go );
	$h  = '<table class="pb-gpsr"><tbody>';
	if ( $gp !== '' ) $h .= '<tr><th>Producent / podmiot odpowiedzialny</th><td>' . esc_html( $gp ) . '</td></tr>';
	if ( $marki ) $h .= '<tr><th>Marka</th><td>' . esc_html( implode( ', ', $marki ) ) . '</td></tr>';
	foreach ( $marki as $m ) if ( isset( $PRODUCENCI[ $m ] ) ) $h .= '<tr><th>Producent' . ( count( $marki ) > 1 ? ' (' . esc_html( $m ) . ')' : '' ) . '</th><td>' . esc_html( $PRODUCENCI[ $m ] ) . '</td></tr>';
	$h .= '<tr><th>Sprzedawca i kontakt w sprawach bezpieczeństwa</th><td>Online Trade Services Kamil Kaluga, Rybical 139, 11-520 Ryn, Polska<br>'
		. 'tel. +48 797 878 356, e-mail: sklep@pbfish.pl' . '</td></tr>';
	if ( $product->get_sku() || $product->is_type( 'variable' ) ) $h .= '<tr><th>Identyfikacja produktu</th><td>kod produktu (SKU) podany na karcie produktu i na opakowaniu</td></tr>';
	$h .= '<tr><th>Ostrzeżenia</th><td>' . implode( '<br>', array_map( 'esc_html', array_unique( $ostrz ) ) ) . '</td></tr>';
	$h .= '</tbody></table>';
	return $h;
}
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	$tabs['pb_gpsr'] = array( 'title' => 'Informacje o bezpieczeństwie', 'priority' => 90, 'callback' => function () { global $product; echo pbfish_gpsr( $product ); } );
	return $tabs;
}, 99 );

// ===== Darmowa dostawa od progu (opcja pbfish_darmowa_od, ustawia setup/shipping.php) =====
// Gratis: Paczkomat i Kurier (identyfikatory w pbfish_shipping_ids). Kurier za pobraniem pozostaje płatny.
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	$prog = (float) get_option( 'pbfish_darmowa_od', 0 );
	if ( $prog <= 0 || ! WC()->cart ) return $rates;
	$suma = (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax() - (float) WC()->cart->get_discount_total() - (float) WC()->cart->get_discount_tax();
	if ( $suma < $prog ) return $rates;
	$ids = get_option( 'pbfish_shipping_ids', array() );
	foreach ( array( 'paczkomat', 'kurier' ) as $k ) {
		$rid = 'flat_rate:' . ( $ids[ $k ] ?? 0 );
		if ( isset( $rates[ $rid ] ) ) { $rates[ $rid ]->set_cost( 0 ); $rates[ $rid ]->set_taxes( array() ); }
	}
	return $rates;
}, 20 );

// ===== Opis kategorii: pod produktami, w ramce (teksty SEO pisze właściciel: Produkty → Kategorie → Opis) =====
add_action( 'wp', function () {
	if ( ! function_exists( 'is_product_category' ) || ! ( is_product_category() || is_tax( 'product_brand' ) ) ) return;
	remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
	remove_action( 'woocommerce_archive_description', 'wc_brands_archive_description', 10 ); // opis marki też pod produktami
	add_action( 'woocommerce_after_shop_loop', function () {
		if ( is_paged() ) return; // tekst kategorii tylko na stronie 1 (strona 2+ = same produkty, bez powielonej treści; 2026-12-13)
		$t = get_queried_object();
		if ( $t && trim( wp_strip_all_tags( $t->description ) ) !== '' && mb_strlen( wp_strip_all_tags( $t->description ) ) > 60 ) {
			echo '<section class="pb-cat-opis">' . pbfish_linkuj_marki( wp_kses_post( wpautop( $t->description ) ) ) . '</section>';
		}
	}, 30 );
} );

// ===== Linki wewnętrzne na karcie produktu =====
// „Pasuje do tego produktu”: przynęta → wędki o pasującym przeznaczeniu (pa_metoda) i kołowrotek;
// wędka → kategorie przynęt wg przeznaczenia (+ przykładowe produkty) i kołowrotek; kołowrotek → wędki.
function pbfish_linki_produkty( $args ) {
	return wc_get_products( array_merge( array( 'limit' => 4, 'status' => 'publish', 'stock_status' => 'instock', 'orderby' => 'rand' ), $args ) );
}
// Wędki ze zintegrowanym nawijakiem (Bałałajka) – bez kołowrotka w powiązaniach.
function pbfish_bez_kolowrotka( $p ) { return $p && mb_stripos( $p->get_name(), 'Bałałajka' ) !== false; }
function pbfish_pasuje_do( $product ) {
	$id = $product->get_id(); $sekcje = array();
	$kat_link = function ( $slug ) { $t = get_term_by( 'slug', $slug, 'product_cat' ); return $t ? '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>' : ''; };
	// miniatura + nazwa + cena (bez przycisku – klient wchodzi na kartę i ogląda produkt przed zakupem)
	$lista = function ( $prods ) { return implode( '', array_map( function ( $p ) { $u = esc_url( $p->get_permalink() ); $cena = $p->is_type( 'variable' ) ? 'od ' . wc_price( $p->get_variation_price( 'min', true ) ) : wc_price( wc_get_price_to_display( $p ) ); return '<li><a class="pb-pz-i" href="' . $u . '">' . $p->get_image( array( 64, 64 ), array( 'loading' => 'lazy', 'alt' => '' ) ) . '</a><a class="pb-pz-n" href="' . $u . '">' . esc_html( preg_replace( '/\s(podlodowa|podlodowy|podlodowe)\b/u', '', preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0] ) ) . '</a> <span>' . $cena . '</span></li>'; }, $prods ) ); };
	$PRZYNETY = array( 'balansowki' => 'Na balansówki', 'blachy-podlodowe' => 'Na blaszki', 'przynety-vib' => 'Na cykady VIB' );
	foreach ( $PRZYNETY as $slug => $metoda ) {
		if ( ! has_term( $slug, 'product_cat', $id ) ) continue;
		$t = get_term_by( 'name', $metoda, 'pa_metoda' );
		$wedki = $t ? pbfish_linki_produkty( array( 'category' => array( 'wedki-podlodowe' ), 'tax_query' => array( array( 'taxonomy' => 'pa_metoda', 'field' => 'term_id', 'terms' => $t->term_id ) ), 'limit' => 3 ) ) : array();
		if ( $wedki ) $sekcje[] = '<h4>Wędki do tej przynęty</h4><ul>' . $lista( $wedki ) . '</ul>';
		$kol = pbfish_linki_produkty( array( 'category' => array( 'kolowrotki-podlodowe' ), 'limit' => 1 ) );
		if ( $kol ) $sekcje[] = '<h4>Kołowrotek</h4><ul>' . $lista( $kol ) . '</ul>';
	}
	if ( has_term( 'wedki-podlodowe', 'product_cat', $id ) ) {
		$metody = $product->get_attribute( 'pa_metoda' );
		foreach ( array( 'Na balansówki' => 'balansowki', 'Na blaszki' => 'blachy-podlodowe', 'Na cykady VIB' => 'przynety-vib' ) as $m => $slug ) {
			if ( strpos( $metody, $m ) === false ) continue;
			$pr = pbfish_linki_produkty( array( 'category' => array( $slug ), 'limit' => 3 ) );
			if ( $pr ) $sekcje[] = '<h4>' . $kat_link( $slug ) . ' do tej wędki</h4><ul>' . $lista( $pr ) . '</ul>';
		}
		$kol = pbfish_bez_kolowrotka( $product ) ? array() : pbfish_linki_produkty( array( 'category' => array( 'kolowrotki-podlodowe' ), 'limit' => 1 ) );
		if ( $kol ) $sekcje[] = '<h4>Kołowrotek do tej wędki</h4><ul>' . $lista( $kol ) . '</ul>';
	}
	if ( has_term( 'kolowrotki-podlodowe', 'product_cat', $id ) ) {
		$w = array_slice( array_values( array_filter( pbfish_linki_produkty( array( 'category' => array( 'wedki-podlodowe' ), 'limit' => 6 ) ), function ( $x ) { return ! pbfish_bez_kolowrotka( $x ); } ) ), 0, 4 );
		if ( $w ) $sekcje[] = '<h4>' . $kat_link( 'wedki-podlodowe' ) . ' do tego kołowrotka</h4><ul>' . $lista( $w ) . '</ul>';
	}
	return $sekcje ? '<section class="pb-pasuje"><h3>Pasuje do tego produktu</h3><div class="pb-pasuje-g">' . implode( '', array_map( function ( $s ) { return '<div>' . $s . '</div>'; }, $sekcje ) ) . '</div></section>' : '';
}
add_filter( 'the_content', function ( $html ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! in_the_loop() ) return $html;
	global $product;
	if ( ! $product instanceof WC_Product ) return $html;
	// wzmianki o konkretnych produktach w opisie → link (pierwsze wystąpienie, poza nagłówkami i linkami)
	foreach ( array( 'Iron Wolf Ultra 800' => 'RIT-UL080' ) as $fraza => $sku ) {
		$pid = wc_get_product_id_by_sku( $sku );
		if ( $pid && $pid !== $product->get_id() ) $html = preg_replace( '/(?<![>\w])(' . preg_quote( $fraza, '/' ) . ')(?![^<]*<\/(a|h\d)>)/u', '<a href="' . esc_url( get_permalink( $pid ) ) . '">$1</a>', $html, 1 );
	}
	return $html . pbfish_pasuje_do( $product );
}, 20 );

// ===== Panel: lista produktów bez kolumn Rank Math (zajmowały dużo miejsca) =====
$pb_bez_rm = function ( $cols ) {
	foreach ( array_keys( $cols ) as $k ) if ( strpos( $k, 'rank_math' ) === 0 ) unset( $cols[ $k ] );
	return $cols;
};
add_filter( 'manage_edit-product_columns', $pb_bez_rm, 999 );
add_filter( 'manage_product_posts_columns', $pb_bez_rm, 999 );

// ===== Panel: Produkty → Stany magazynowe (każdy kod SKU osobno, także warianty wagi) =====
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=product', 'Stany magazynowe', 'Stany magazynowe', 'manage_woocommerce', 'pb-stany', function () {
		$wiersze = array();
		foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ), 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$kat = wc_get_product_terms( $p->get_id(), 'product_cat' );
			$poz = $p->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $p->get_children() ) ) : array( $p );
			foreach ( $poz as $i ) {
				$wiersze[] = array(
					'sku'   => $i->get_sku(),
					'nazwa' => preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0],
					'war'   => $i->is_type( 'variation' ) ? $i->get_meta( '_pb_waga' ) : '',
					'kat'   => $kat ? end( $kat )->name : '',
					'stan'  => $i->get_manage_stock() ? (int) $i->get_stock_quantity() : ( $i->is_in_stock() ? '✓' : '0' ),
					'cena'  => wc_price( wc_get_price_to_display( $i ) ),
					'edit'  => get_edit_post_link( $p->get_id() ),
				);
			}
		}
		usort( $wiersze, function ( $a, $b ) { return strnatcmp( $a['sku'], $b['sku'] ); } );
		$suma = array_sum( array_map( function ( $w ) { return is_int( $w['stan'] ) ? $w['stan'] : 0; }, $wiersze ) );
		echo '<div class="wrap"><h1>Stany magazynowe <a href="#" class="page-title-action" onclick="window.print();return false;">Drukuj</a></h1>';
		echo '<p>' . count( $wiersze ) . ' kodów SKU, razem ' . $suma . ' szt. Kliknij nazwę, aby edytować produkt (stan wariantu: zakładka Warianty).</p>';
		echo '<table class="widefat striped pb-stany"><thead><tr><th>Kod (SKU)</th><th>Produkt</th><th>Waga</th><th>Kategoria</th><th style="text-align:right">Stan</th><th style="text-align:right">Cena</th></tr></thead><tbody>';
		foreach ( $wiersze as $w ) {
			$alarm = is_int( $w['stan'] ) && $w['stan'] <= 0 ? ' style="color:#b32d2e;font-weight:700"' : '';
			echo '<tr><td><code>' . esc_html( $w['sku'] ) . '</code></td><td><a href="' . esc_url( $w['edit'] ) . '">' . esc_html( $w['nazwa'] ) . '</a></td><td>' . esc_html( $w['war'] ) . '</td><td>' . esc_html( $w['kat'] ) . '</td><td' . $alarm . ' align="right"><b>' . esc_html( $w['stan'] ) . '</b></td><td align="right">' . wp_kses_post( $w['cena'] ) . '</td></tr>';
		}
		echo '</tbody></table><style>@media print{#adminmenumain,#wpadminbar,.page-title-action,#wpfooter,.notice{display:none!important}#wpcontent{margin:0!important}}.pb-stany td,.pb-stany th{padding:6px 10px}</style></div>';
	} );
} );

// ===== Obrazy: miniatury w formacie WebP (mniejsze pliki, szybsze ładowanie). Oryginał zostaje w JPG/PNG. =====
add_filter( 'image_editor_output_format', function ( $f ) {
	$f['image/jpeg'] = 'image/webp';
	$f['image/png']  = 'image/webp';
	return $f;
} );

// Opis kategorii: dłuższy tekst zwinięty do pierwszego akapitu z przyciskiem „Czytaj więcej” (cały tekst jest w kodzie - Google go czyta).
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product_category' ) || ! ( is_product_category() || is_tax( 'product_brand' ) ) ) return; ?>
<script>
(function(){ var o=document.querySelector('.pb-cat-opis'); if(!o||o.scrollHeight<320) return;
	o.classList.add('pb-zwiniety'); var b=document.createElement('button'); b.type='button'; b.className='pb-wiecej'; b.textContent='Czytaj więcej'; b.setAttribute('aria-expanded','false');
	b.addEventListener('click',function(){ var z=o.classList.toggle('pb-zwiniety'); b.textContent=z?'Czytaj więcej':'Zwiń'; b.setAttribute('aria-expanded',z?'false':'true'); });
	o.after(b);
})();
</script>
<?php } );

// Opisy kategorii i tagów: dozwolony pełny HTML wpisów (nagłówki H2/H3, listy, linki) zamiast okrojonego filtra WordPressa.
remove_filter( 'pre_term_description', 'wp_filter_kses' );
add_filter( 'pre_term_description', 'wp_kses_post' );

// Favicon: własne pliki PNG/ICO z katalogu głównego zamiast ikon WordPressa (po przejściu na WebP były w WebP).
add_action( 'init', function () { remove_action( 'wp_head', 'wp_site_icon', 99 ); remove_action( 'login_head', 'wp_site_icon', 99 ); } );
add_action( 'wp_head', function () {
	$u = home_url( '/' );
	echo '<link rel="icon" href="' . $u . 'favicon.ico" sizes="48x48">' . "\n";
	echo '<link rel="icon" type="image/png" href="' . $u . 'favicon-32.png" sizes="32x32">' . "\n";
	echo '<link rel="icon" type="image/png" href="' . $u . 'favicon-192.png" sizes="192x192">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . $u . 'favicon-180.png" sizes="180x180">' . "\n";
}, 2 );

// Apaczka (Alsendo Connect): zawartość przesyłki = „PB Fish – zamówienie nr 123” (tylko gdy numer pobiera wtyczka Apaczki).
add_filter( 'woocommerce_order_number', function ( $nr ) {
	foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 8 ) as $f ) {
		if ( ( $f['function'] ?? '' ) === 'get_parcel_content' && strpos( $f['class'] ?? '', 'Alsendo' ) !== false ) return 'PB Fish – zamówienie nr ' . $nr;
	}
	return $nr;
}, 99 );

// Wymiary paczki wg zawartości: wędka „długa” (meta _pb_paczka 80x8x8) > wędka dwuczęściowa (50x8x8) > przynęty (20x10x10, ustawienia).
function pbfish_paczka_dla_produktow( $product_ids ) {
	$naj = null;
	foreach ( $product_ids as $pid ) {
		$w = (string) get_post_meta( $pid, '_pb_paczka', true );
		if ( $w && ( ! $naj || (int) $w > (int) $naj ) ) $naj = $w; // porównanie po długości
	}
	return $naj; // np. '80x8x8' albo null (brak wędki)
}
function pbfish_apaczka_wymiary_zam() {
	static $wynik = false;
	if ( $wynik !== false ) return $wynik;
	$id = absint( $_REQUEST['order_id'] ?? ( $_REQUEST['id'] ?? ( $_REQUEST['post'] ?? 0 ) ) );
	$o  = $id ? wc_get_order( $id ) : null;
	$wynik = $o ? pbfish_paczka_dla_produktow( array_map( function ( $it ) { return $it->get_product_id(); }, array_values( $o->get_items() ) ) ) : null;
	return $wynik;
}
foreach ( array( 'package_length' => 0, 'package_width' => 1, 'package_height' => 2 ) as $pole => $i ) {
	add_filter( 'pre_option_alsendo_connect_settings_general_' . $pole, function ( $v ) use ( $i ) {
		if ( ! is_admin() || ! function_exists( 'wc_get_order' ) ) return $v;
		$w = pbfish_apaczka_wymiary_zam();
		return $w ? explode( 'x', $w )[ $i ] : $v;
	} );
}

// Koszyk: długa wędka (paczka > 64 cm) nie mieści się w Paczkomacie - ukrywamy tę metodę dostawy.
add_filter( 'woocommerce_package_rates', function ( $rates, $package ) {
	$ids = array();
	foreach ( $package['contents'] ?? array() as $it ) $ids[] = $it['product_id'];
	$w = pbfish_paczka_dla_produktow( $ids );
	if ( $w && (int) $w > 64 ) {
		$pacz = 'flat_rate:' . ( get_option( 'pbfish_shipping_ids', array() )['paczkomat'] ?? 0 );
		unset( $rates[ $pacz ] );
	}
	return $rates;
}, 30, 2 );

// Apaczka: pole „Zawartość przesyłki” w formularzu zamówienia jest zablokowane (przeglądarka go nie wysyła), więc
// przed „Wyślij paczkę” uzupełniamy pustą zawartość tekstem „PB Fish – zamówienie nr X” (priorytet 1 = przed wtyczką).
add_action( 'wp_ajax_alsendo_connect', function () {
	if ( ( $_REQUEST['alsendo_connect_action'] ?? '' ) === '' || strpos( (string) $_REQUEST['alsendo_connect_action'], 'create_package' ) !== 0 ) return;
	$id = absint( $_POST['order_id'] ?? 0 );
	$o  = $id ? wc_get_order( $id ) : null;
	if ( ! $o ) return;
	$tekst = 'PB Fish – zamówienie nr ' . $o->get_id();
	if ( empty( $_POST['alsendo_connect_create']['package_properties']['package_contents'] ) ) {
		$_POST['alsendo_connect_create']['package_properties']['package_contents'] = $tekst;
		unset( $_POST['alsendo_connect_create']['package_properties']['package_contents_tag'] );
	}
	// Pobranie: wtyczka liczy grosze z ucięciem (321,9 → 32189), a pobranie z zaokrągleniem (32190) – Apaczka odrzuca
	// „wartość niższa niż pobranie”. Deklaracja = pobranie + 1 gr (2026-12-10).
	$cod = (float) str_replace( ',', '.', (string) ( $_POST['alsendo_connect_create']['additional_options']['cod_amount'] ?? 0 ) );
	if ( $cod > 0 ) {
		$dek = (float) str_replace( ',', '.', (string) ( $_POST['alsendo_connect_create']['package_properties']['declared_content'] ?? 0 ) );
		if ( $dek < $cod + 0.01 ) $_POST['alsendo_connect_create']['package_properties']['declared_content'] = number_format( $cod + 0.01, 2, '.', '' );
	}
}, 1 );

// Dane strukturalne produktu (Search Console „Informacje o sprzedawcy”): koszt i czas dostawy, zasady zwrotu,
// validFrom oraz logo sprzedawcy – dopisywane do oferty Rank Math. aggregateRating/review dodaje Rank Math sam, gdy są opinie.
// Produkt z wariantami (wagi): osobna oferta dla każdego wariantu (sku, cena, dostępność z przedsprzedażą, adres wariantu) zamiast
// zbiorczej AggregateOffer / jednej oferty – feed Google linkuje do wariantu, Merchant porównuje cenę i dostępność wariantu (2026-12-13).
// Priorytet 98: koszty dostawy i zwroty (99) oraz przedsprzedaż (1000) dokładają się potem do każdej oferty.
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_singular( 'product' ) ) return $data;
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! $product->is_type( 'variable' ) ) return $data;
	foreach ( $data as $k => $e ) {
		if ( ! is_array( $e ) || ( $e['@type'] ?? '' ) !== 'Product' || empty( $e['offers'] ) ) continue;
		$baza = isset( $e['offers']['@type'] ) ? $e['offers'] : ( $e['offers'][0] ?? array() );
		$nowe = array();
		foreach ( $product->get_children() as $cid ) {
			$v = wc_get_product( $cid );
			if ( ! $v || 'publish' !== $v->get_status() || '' === $v->get_price() ) continue;
			$cena = number_format( (float) wc_get_price_to_display( $v ), 2, '.', '' );
			$dost = ! $v->is_in_stock() ? 'OutOfStock' : ( function_exists( 'pbfish_przed_dni' ) && pbfish_przed_dni( $v ) ? 'PreOrder' : 'InStock' );
			$o = array( '@type' => 'Offer', 'sku' => $v->get_sku(), 'url' => $v->get_permalink(), 'price' => $cena, 'priceCurrency' => 'PLN',
				'priceSpecification' => array( 'price' => $cena, 'priceCurrency' => 'PLN', 'valueAddedTaxIncluded' => 'true' ),
				'availability' => 'https://schema.org/' . $dost, 'itemCondition' => 'https://schema.org/NewCondition' );
			if ( ! empty( $baza['priceValidUntil'] ) ) $o['priceValidUntil'] = $baza['priceValidUntil'];
			if ( ! empty( $baza['seller'] ) ) $o['seller'] = $baza['seller'];
			$gtin = method_exists( $v, 'get_global_unique_id' ) ? (string) $v->get_global_unique_id() : '';
			if ( strlen( $gtin ) >= 8 ) $o['gtin'] = $gtin;
			$nowe[] = $o;
		}
		if ( $nowe ) $data[ $k ]['offers'] = $nowe;
	}
	return $data;
}, 98 );
// …i czas przygotowania wysyłki oferty wariantu w przedsprzedaży = dni przedsprzedaży tego wariantu (jak g:max_handling_time w feedzie).
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_singular( 'product' ) || ! function_exists( 'pbfish_przed_dni' ) ) return $data;
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! $product->is_type( 'variable' ) ) return $data;
	foreach ( $data as $k => $e ) {
		if ( ! is_array( $e ) || ( $e['@type'] ?? '' ) !== 'Product' || empty( $e['offers'][0] ) ) continue;
		foreach ( $e['offers'] as $n => $o ) {
			if ( empty( $o['sku'] ) || false === strpos( (string) ( $o['availability'] ?? '' ), 'PreOrder' ) ) continue;
			$v = wc_get_product( wc_get_product_id_by_sku( $o['sku'] ) );
			$d = $v ? pbfish_przed_dni( $v ) : 0;
			if ( $d && isset( $o['shippingDetails']['deliveryTime']['handlingTime'] ) ) $data[ $k ]['offers'][ $n ]['shippingDetails']['deliveryTime']['handlingTime']['maxValue'] = $d;
		}
	}
	return $data;
}, 1001 );

add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_singular( 'product' ) ) return $data;
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product ) return $data;
	$prog  = (float) get_option( 'pbfish_darmowa_od', 199 );
	$cena  = (float) wc_get_price_to_display( $product );
	$dlugi = (int) $product->get_meta( '_pb_paczka' ) > 64 || preg_match( '/^(\d+)x/', (string) $product->get_meta( '_pb_paczka' ), $m ) && (int) $m[1] > 64;
	$koszt = $cena >= $prog ? 0 : ( $dlugi ? 17 : 15 );
	$wysylka = array(
		'@type' => 'OfferShippingDetails',
		'shippingRate' => array( '@type' => 'MonetaryAmount', 'value' => $koszt, 'currency' => 'PLN' ),
		'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => 'PL' ),
		'deliveryTime' => array(
			'@type' => 'ShippingDeliveryTime',
			'handlingTime' => array( '@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY' ),
			'transitTime'  => array( '@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 2, 'unitCode' => 'DAY' ),
		),
	);
	$zwrot = array(
		'@type' => 'MerchantReturnPolicy',
		'applicableCountry' => 'PL',
		'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
		'merchantReturnDays' => 14,
		'returnMethod' => 'https://schema.org/ReturnByMail',
		'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility',
	);
	$od   = $product->get_date_created() ? $product->get_date_created()->date( 'c' ) : '';
	$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'site_logo' ), 'full' ) ?: '';
	$popraw = function ( $o ) use ( $wysylka, $zwrot, $od, $logo ) {
		if ( ! is_array( $o ) ) return $o;
		$o['shippingDetails'] = $wysylka;
		$o['hasMerchantReturnPolicy'] = $zwrot;
		if ( $od && empty( $o['validFrom'] ) ) $o['validFrom'] = $od;
		// GSC 2026-12-29 „Należy określić validThrough lub priceValidUntil”: oferty wariantów (filtr 98) nie dostawały daty – jak Rank Math: 31.12 przyszłego roku
		if ( empty( $o['priceValidUntil'] ) && empty( $o['validThrough'] ) ) $o['priceValidUntil'] = ( (int) wp_date( 'Y' ) + 1 ) . '-12-31';
		if ( $logo && isset( $o['seller'] ) && is_array( $o['seller'] ) && empty( $o['seller']['logo'] ) ) $o['seller']['logo'] = $logo;
		return $o;
	};
	foreach ( $data as $k => $e ) {
		if ( ! is_array( $e ) || ( $e['@type'] ?? '' ) !== 'Product' || empty( $e['offers'] ) ) continue;
		$of = $e['offers'];
		$data[ $k ]['offers'] = isset( $of['@type'] ) ? $popraw( $of ) : array_map( $popraw, $of );
	}
	return $data;
}, 99 );

// Zamówienie (blokowe): domyślnie paragon; „Chcę fakturę VAT” odsłania pola Firma i NIP (wtedy wymagane).
// Pola są widoczne w zamówieniu w panelu i w mailach (meta _wc_other/pbfish/…).
add_action( 'woocommerce_init', function () {
	if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) return;
	$gdy_faktura = function ( $warunek ) {
		return array( 'type' => 'object', 'properties' => array( 'checkout' => array( 'properties' => array( 'additional_fields' => array( 'properties' => array( 'pbfish/faktura' => $warunek ) ) ) ) ) );
	};
	$ukryj  = $gdy_faktura( array( 'not' => array( 'const' => true ) ) );
	$wymagaj = array( 'type' => 'object', 'properties' => array( 'checkout' => array( 'properties' => array( 'additional_fields' => array( 'required' => array( 'pbfish/faktura' ), 'properties' => array( 'pbfish/faktura' => array( 'const' => true ) ) ) ) ) ) );
	woocommerce_register_additional_checkout_field( array( 'id' => 'pbfish/faktura', 'label' => 'Chcę fakturę VAT zamiast paragonu', 'location' => 'order', 'type' => 'checkbox' ) );
	woocommerce_register_additional_checkout_field( array( 'id' => 'pbfish/firma', 'label' => 'Nazwa firmy', 'location' => 'order', 'type' => 'text', 'required' => $wymagaj, 'hidden' => $ukryj ) );
	woocommerce_register_additional_checkout_field( array( 'id' => 'pbfish/nip', 'label' => 'NIP', 'location' => 'order', 'type' => 'text', 'required' => $wymagaj, 'hidden' => $ukryj,
		'sanitize_callback' => function ( $v ) { return preg_replace( '/[^0-9A-Z]/', '', strtoupper( (string) $v ) ); },
		'validate_callback' => function ( $v ) { if ( $v !== '' && ! preg_match( '/^(PL)?\d{10}$/', $v ) ) return new WP_Error( 'pb_nip', 'NIP powinien mieć 10 cyfr.' ); } ) );
	woocommerce_register_additional_checkout_field( array( 'id' => 'pbfish/adres_faktury', 'label' => 'Adres firmy (jeśli inny niż adres wysyłki)', 'location' => 'order', 'type' => 'text', 'required' => false, 'hidden' => $ukryj ) );
} );
// Dokument sprzedaży dla pracownika: „Paragon” albo „Faktura: firma, NIP”.
function pbfish_dokument( $o ) {
	if ( ! $o || ! $o->get_meta( '_wc_other/pbfish/faktura' ) ) return 'Paragon';
	$t = 'Faktura VAT: ' . trim( $o->get_meta( '_wc_other/pbfish/firma' ) ) . ', NIP ' . trim( $o->get_meta( '_wc_other/pbfish/nip' ) );
	$a = trim( (string) $o->get_meta( '_wc_other/pbfish/adres_faktury' ) );
	return $a ? $t . ', ' . $a : $t;
}


// ===== Marki (strony /marka/…/, setup/marki.php): link przy pierwszej wzmiance o marce w opisach kategorii i artykułach =====
function pbfish_linkuj_marki( $html ) {
	if ( ! taxonomy_exists( 'product_brand' ) ) return $html;
	$teraz = is_tax( 'product_brand' ) ? get_queried_object_id() : 0;
	foreach ( get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true ) ) as $t ) {
		if ( (int) $t->term_id === (int) $teraz ) continue;
		$url = get_term_link( $t ); if ( is_wp_error( $url ) || strpos( $html, $url ) !== false ) continue; // już jest link do marki
		// pierwsze wystąpienie poza linkami i nagłówkami
		$html = preg_replace( '/(?<![\w>\/-])(' . preg_quote( $t->name, '/' ) . ')(?![\w-])(?![^<]*<\/(a|h1|h2|h3|h4)>)/u', '<a href="' . esc_url( $url ) . '">$1</a>', $html, 1 );
	}
	return $html;
}
add_filter( 'the_content', function ( $html ) {
	return ( is_singular( 'post' ) && in_the_loop() ) ? pbfish_linkuj_marki( $html ) : $html;
}, 25 );
// Na karcie produktu WooCommerce Marki dopisuje „Marka: …” w metadanych – marka jest już nad nazwą.
add_action( 'wp', function () { if ( function_exists( 'is_product' ) && is_product() ) { global $wp_filter; remove_action( 'woocommerce_product_meta_end', array( $GLOBALS['WC_Brands'] ?? null, 'show_brand' ) ); } } );


// Stary adres strony sklepu (WooCommerce „Shop” /shop/, był w Google) → /sklep/ (301), z zachowaniem dalszej części adresu.
add_action( 'template_redirect', function () {
	$sciezka = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( preg_match( '#^/shop(/.*)?$#', $sciezka, $m ) ) {
		$q = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
		wp_redirect( home_url( '/sklep' . ( $m[1] ?? '/' ) ) . ( $q ? '?' . $q : '' ), 301 );
		exit;
	}
}, 1 );

// Listy produktów (strony marek / kategorii): Rank Math dokłada zagnieżdżoną listę produktów BEZ ceny – Search Console zgłasza
// błąd krytyczny „Należy określić offers, review lub aggregateRating”. Pełne dane produktu (z ceną) są na kartach produktów,
// więc z list usuwamy węzły Product bez oferty.
function pbfish_jsonld_bez_pustych_produktow( $o ) {
	if ( ! is_array( $o ) ) return $o;
	$out = array();
	foreach ( $o as $k => $v ) {
		if ( is_array( $v ) ) {
			$t = $v['@type'] ?? null; $t = is_array( $t ) ? $t : array( $t );
			if ( ( in_array( 'Product', $t, true ) || in_array( 'ProductGroup', $t, true ) ) && empty( $v['offers'] ) && empty( $v['review'] ) && empty( $v['aggregateRating'] ) ) continue;
			$v = pbfish_jsonld_bez_pustych_produktow( $v );
			if ( isset( $v['@graph'] ) && is_array( $v['@graph'] ) && ! $v['@graph'] ) continue; // pusta zagnieżdżona lista
		}
		$out[ $k ] = $v;
	}
	return array_is_list( $o ) ? array_values( $out ) : $out;
}
add_filter( 'rank_math/json_ld', function ( $data ) {
	return is_singular( 'product' ) ? $data : pbfish_jsonld_bez_pustych_produktow( $data );
}, 999 );

// ===== Kanały RSS i strona autora (2026-12-07): bez indeksowania kanałów, bez linków do kanałów kategorii/autora/komentarzy,
// strona autora (ujawnia login) → 301 na stronę główną. Główny /feed/ działa dalej (poradnik), ale z noindex.
add_action( 'template_redirect', function () {
	if ( is_author() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; }
	// strona główna (statyczna) nie ma kolejnych stron – /page/2/ to duplikat
	if ( is_front_page() && max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ) > 1 ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; }
	// wersje do osadzania (/embed/) – bez indeksowania
	if ( is_embed() ) header( 'X-Robots-Tag: noindex, follow', true );
	if ( is_feed() ) {
		if ( is_author() || is_comment_feed() || is_tax() || is_category() || is_post_type_archive() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; }
		header( 'X-Robots-Tag: noindex, follow', true );
	}
}, 1 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
add_filter( 'feed_links_show_comments_feed', '__return_false' );
// API użytkowników bez logowania nie ujawnia loginów (/wp-json/wp/v2/users)
add_filter( 'rest_endpoints', function ( $e ) {
	if ( ! is_user_logged_in() ) { unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] ); }
	return $e;
} );

// ===== Zepsute linki do produktów (2026-12-10): /produkt/<slug>/<doklejony tekst> → 301 na produkt
// (np. link w poście FB z doklejonym słowem: …/bez-przynety/Dla?fbclid=… dawał 404). Parametry (fbclid, utm) zostają.
add_action( 'template_redirect', function () {
	if ( ! is_404() ) return;
	$sciezka = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( ! preg_match( '#^produkt/([^/]+)/.+#', $sciezka, $m ) ) return;
	$p = get_page_by_path( $m[1], OBJECT, 'product' );
	if ( ! $p || 'publish' !== $p->post_status ) return;
	$q = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
	wp_safe_redirect( get_permalink( $p ) . ( $q ? '?' . $q : '' ), 301 ); exit;
} );

// ===== Wyprzedane produkty (2026-12-10) =====
// 1) Listy (sklep, kategorie, marki, szukanie): dostępne produkty przed wyprzedanymi – przy każdym sposobie sortowania.
add_filter( 'posts_clauses', function ( $c, $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! function_exists( 'is_shop' ) ) return $c;
	if ( ! ( is_shop() || is_product_taxonomy() || is_tax( 'product_brand' ) || ( $q->is_search() && 'product' === $q->get( 'post_type' ) ) ) ) return $c;
	global $wpdb;
	$c['join']   .= " LEFT JOIN {$wpdb->postmeta} pb_ss ON ( pb_ss.post_id = {$wpdb->posts}.ID AND pb_ss.meta_key = '_stock_status' )";
	$c['orderby'] = "( CASE WHEN pb_ss.meta_value = 'outofstock' THEN 1 ELSE 0 END ) ASC" . ( $c['orderby'] ? ', ' . $c['orderby'] : '' );
	return $c;
}, 20, 2 );
// 2) Karta wyprzedanego produktu: „Zapytaj o dostawę” (telefon, e-mail) + podobne dostępne produkty z tej samej kategorii.
function pbfish_wyprzedany_box( $product ) {
	if ( ! $product instanceof WC_Product || $product->is_in_stock() ) return '';
	$nazwa = preg_split( '/\s+[–-]\s+/u', $product->get_name(), 2 )[0];
	$mail  = 'mailto:sklep@pbfish.pl?subject=' . rawurlencode( 'Dostawa: ' . $nazwa ) . '&body=' . rawurlencode( 'Dzień dobry, kiedy będzie dostępny produkt ' . $nazwa . ' (' . $product->get_permalink() . ')?' );
	$h = '<div class="pb-brak"><p class="pb-brak-t"><strong>Zapytaj o dostawę</strong> – sprawdzimy, kiedy produkt wróci, i damy znać.</p>'
		. '<p class="pb-brak-k"><a href="tel:+48797878356">📞 797 878 356</a> <a href="' . esc_url( $mail ) . '">✉️ sklep@pbfish.pl</a></p>';
	$kat = wc_get_product_term_ids( $product->get_id(), 'product_cat' );
	$pod = $kat ? wc_get_products( array( 'limit' => 3, 'status' => 'publish', 'stock_status' => 'instock', 'category' => array_map( function ( $id ) { return get_term( $id )->slug; }, $kat ), 'exclude' => array( $product->get_id() ), 'orderby' => 'rand' ) ) : array();
	if ( $pod ) {
		$h .= '<p class="pb-brak-t" style="margin-top:10px"><strong>Dostępne od ręki:</strong></p><ul class="pb-brak-l">';
		foreach ( $pod as $p ) {
			$cena = $p->is_type( 'variable' ) ? 'od ' . wc_price( $p->get_variation_price( 'min', true ) ) : wc_price( wc_get_price_to_display( $p ) );
			$h .= '<li><a href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( array( 56, 56 ), array( 'loading' => 'lazy', 'alt' => '' ) ) . '<span>' . esc_html( preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0] ) . '</span><b>' . $cena . '</b></a></li>';
		}
		$h .= '</ul>';
	}
	return $h . '</div>';
}
add_action( 'wp_head', function () { ?>
<style>
/* napis „Brak w magazynie” na kafelkach: mała plakietka w rogu zamiast pasa przez zdjęcie */
.box-image .out-of-stock-label { top:8px !important; left:8px !important; right:auto !important; bottom:auto !important; width:auto !important; transform:none !important; padding:3px 8px !important; font-size:11px !important; line-height:1.3 !important; letter-spacing:0 !important; text-transform:none !important; background:rgba(255,255,255,.92) !important; color:#b11d1d !important; border:1px solid #f0c9c9; border-radius:4px; opacity:1 !important; }
.product-small.out-of-stock .box-image img { opacity:.6; }
.pb-home-zest-p { text-align:center; max-width:640px; margin:-6px auto 14px; color:#5d6f78; }
.pb-brak { margin:10px 0 16px; padding:12px 14px; border:1px solid #f1d2b3; border-radius:10px; background:#fff8f1; font-size:15px; }
.pb-brak p { margin:0 0 6px; } .pb-brak-k a { display:inline-block; margin-right:14px; font-weight:600; color:#0b4f6c; }
.pb-brak ul.pb-brak-l { list-style:none; margin:0 !important; padding:0 !important; } .pb-brak-l .woocommerce-Price-currencySymbol { vertical-align:baseline !important; font-size:inherit !important; top:0 !important; } .pb-brak-l li { margin:0 0 6px; } .pb-brak-l a { display:flex; align-items:center; gap:10px; color:#13303d; }
.pb-brak-l img { width:56px; height:56px; object-fit:contain; background:#fff; border-radius:6px; } .pb-brak-l span { flex:1; line-height:1.3; font-size:14px; } .pb-brak-l b { white-space:nowrap; font-size:14px; }
</style>
<?php } );

// ===== Dane strukturalne produktu: GTIN (EAN) z pola WooCommerce „GTIN/EAN” (2026-12-11) – zgodnie z feedem Google =====
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return $data;
	$p = wc_get_product( get_queried_object_id() );
	if ( ! $p || ! method_exists( $p, 'get_global_unique_id' ) ) return $data;
	$gtin = preg_replace( '/\D/', '', (string) $p->get_global_unique_id() );
	if ( strlen( $gtin ) < 8 ) return $data;
	foreach ( $data as $k => $n ) {
		if ( is_array( $n ) && isset( $n['@type'] ) && 'Product' === $n['@type'] && empty( $n['gtin13'] ) && empty( $n['gtin'] ) ) {
			$data[ $k ][ 13 === strlen( $gtin ) ? 'gtin13' : 'gtin' ] = $gtin;
		}
	}
	return $data;
}, 1001 );

// ===== Zestawy: marka w danych strukturalnych (2026-12-19, GSC „Nie podano identyfikatora globalnego”) =====
// Zestaw nie ma własnej pa_marka – jak w feedzie Google: marka najdroższego składnika (wędki).
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'pbfish_zestaw_skladniki' ) ) return $data;
	$p = wc_get_product( get_the_ID() );
	if ( ! $p || ! get_post_meta( $p->get_id(), '_pb_zestaw', true ) || $p->get_attribute( 'pa_marka' ) !== '' ) return $data;
	$marka = ''; $naj = 0;
	foreach ( pbfish_zestaw_skladniki( $p ) as list( $s ) ) {
		$sp = $s->get_parent_id() ? wc_get_product( $s->get_parent_id() ) : $s;
		if ( (float) $s->get_price() > $naj && $sp && ( $m = $sp->get_attribute( 'pa_marka' ) ) !== '' ) { $naj = (float) $s->get_price(); $marka = $m; }
	}
	if ( $marka === '' ) return $data;
	foreach ( $data as $k => $n ) {
		if ( is_array( $n ) && isset( $n['@type'] ) && 'Product' === $n['@type'] && empty( $n['brand'] ) ) {
			$data[ $k ]['brand'] = array( '@type' => 'Brand', 'name' => $marka );
		}
	}
	return $data;
}, 1002 );

// ===== Telefon: pływający przycisk Messengera chowa się, gdy na ekranie jest przycisk „Dodaj do koszyka” (2026-12-11) =====
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return; ?>
<style>@media (max-width:849px){ .pb-msg{ transition:opacity .2s, transform .2s; } .pb-msg.pb-msg-ukryj{ opacity:0; transform:translateY(12px); pointer-events:none; } }</style>
<script>
(function(){ var m=document.querySelector('.pb-msg'); var f=document.querySelector('form.cart .single_add_to_cart_button, form.cart'); if(!m||!f||!('IntersectionObserver' in window)) return;
 new IntersectionObserver(function(e){ m.classList.toggle('pb-msg-ukryj', e[0].isIntersecting); },{rootMargin:'0px 0px -40px 0px'}).observe(f); })();
</script>
<?php }, 99 );

// Mapa strony Rank Math: odśwież pamięć przy publikacji/zmianie wpisu lub produktu – także zapisanych skryptem (wp-cli),
// bo wtedy Rank Math nie czyścił mapy i nowe artykuły nie trafiały do post-sitemap.xml (2026-12-13).
add_action( 'save_post', function ( $id, $post ) {
	if ( wp_is_post_revision( $id ) || ! in_array( $post->post_type, array( 'post', 'product' ), true ) || 'publish' !== $post->post_status ) return;
	if ( class_exists( '\RankMath\Sitemap\Cache' ) ) \RankMath\Sitemap\Cache::invalidate_storage( $post->post_type );
}, 20, 2 );

// Szybkość (2026-12-13): tła banerów Flatsome (img.bg, rozmiar „original”) bez srcset – telefon pobierał pełne 2000–2560 px.
// Dodajemy srcset z mniejszymi wersjami + sizes=100vw: telefon bierze ok. 768–1024 px, komputer nadal ostrą wersję.
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $att ) {
	if ( empty( $attr['class'] ) || false === strpos( $attr['class'], 'bg ' ) || ! empty( $attr['srcset'] ) ) return $attr;
	$meta = wp_get_attachment_metadata( $att->ID );
	if ( empty( $meta['width'] ) ) return $attr;
	// Flatsome (flatsome_get_attachment_image_no_srcset) wyłącza wp_calculate_image_srcset – lista budowana ręcznie z istniejących rozmiarów
	$baza = trailingslashit( dirname( wp_get_attachment_url( $att->ID ) ) ); $w = array();
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $s ) {
		if ( empty( $s['file'] ) || empty( $s['width'] ) || $s['width'] < 600 || abs( $s['width'] / max( 1, $s['height'] ) - $meta['width'] / max( 1, $meta['height'] ) ) > 0.02 ) continue; // tylko te same proporcje
		$w[ (int) $s['width'] ] = $baza . $s['file'];
	}
	$w[ (int) $meta['width'] ] = wp_get_attachment_url( $att->ID );
	ksort( $w );
	if ( count( $w ) > 1 ) { $attr['srcset'] = implode( ', ', array_map( function ( $u, $x ) { return esc_url( $u ) . ' ' . $x . 'w'; }, $w, array_keys( $w ) ) ); $attr['sizes'] = '100vw'; }
	return $attr;
}, 10, 2 );
// Emotki WordPressa: zbędny skrypt i styl (przeglądarki same pokazują emoji).
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );

// Audyt SEO 2026-12-13: strony informacyjne (szablon domyślny) nie miały nagłówka H1 – dodajemy tytuł strony jako H1.
add_filter( 'the_content', function ( $html ) {
	if ( ! is_page() || is_front_page() || ! in_the_loop() || ! is_main_query() ) return $html;
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) return $html;
	if ( false !== stripos( $html, '<h1' ) ) return $html;
	return '<h1 class="pb-page-h1">' . esc_html( get_the_title() ) . '</h1>' . $html;
}, 5 );
// Poradnik (/poradnik/ = strona wpisów): H1 + krótki wstęp nad listą artykułów.
add_action( 'loop_start', function ( $q ) {
	static $raz = false;
	if ( $raz || ! $q->is_main_query() || ! is_home() || is_paged() ) return;
	$raz = true;
	echo '<header class="pb-poradnik-head"><h1 class="pb-page-h1">Poradnik: łowienie okoni spod lodu</h1>'
		. '<p>Praktyczne porady PB Fish: gdzie szukać okoni zimą, jak łowić na balansówki, blaszki i mormyszkę oraz jak dobrać wędkę podlodową. Bez lania wody – tylko to, co przydaje się na lodzie.</p></header>';
} );
add_action( 'wp_head', function () {
	if ( ! is_page() && ! is_home() ) return; ?>
<style>.pb-page-h1{font-size:2em;line-height:1.2;margin:.2em 0 .6em;color:#0b4f6c}.pb-poradnik-head{width:100%;max-width:1080px;margin:0 auto 1.2em;padding:0 15px}.pb-poradnik-head p{max-width:780px;color:#2b3a42}</style>
<?php } );
// Kategoria wpisów /poradnik-kategoria/poradnik/ to kopia strony /poradnik/ – przekierowanie 301 (bez duplikatu w Google).
add_action( 'template_redirect', function () {
	if ( is_category( 'poradnik' ) && ! is_feed() ) { wp_safe_redirect( home_url( is_paged() ? '/poradnik/page/' . (int) get_query_var( 'paged' ) . '/' : '/poradnik/' ), 301 ); exit; }
} );

// Paginacja list (kategorie, marki, sklep, poradnik): strona 2+ ma własny tytuł i opis („– strona N”), indeksowana z własnym kanonicznym (2026-12-13).
add_filter( 'rank_math/frontend/title', function ( $title ) {
	$n = (int) get_query_var( 'paged' );
	if ( $n < 2 || ! is_archive() && ! is_home() && ! ( function_exists( 'is_shop' ) && is_shop() ) ) return $title;
	if ( false !== mb_stripos( $title, 'strona ' . $n ) ) return $title;
	return preg_match( '/\s\|\s/u', $title ) ? preg_replace( '/\s\|\s(?!.*\s\|\s)/u', ' – strona ' . $n . ' | ', $title, 1 ) : $title . ' – strona ' . $n;
} );
add_filter( 'rank_math/frontend/description', function ( $d ) {
	$n = (int) get_query_var( 'paged' );
	if ( $n < 2 || '' === (string) $d || ! is_archive() && ! is_home() && ! ( function_exists( 'is_shop' ) && is_shop() ) ) return $d;
	return 'Strona ' . $n . '. ' . $d;
} );

// ===== Przełącznik „odmian” między osobnymi kartami (2026-12-14) =====
// Wędki różniące się jednym parametrem mają osobne karty (adresy, historia w Google), a na każdej karcie pod ceną są przyciski
// do przełączenia na drugą kartę. Nowa para: dopisz grupę (kody produktów => etykieta). Tylko wędki – nie zestawy.
function pbfish_odmiany_grupy() {
	return array(
		array( 'etykieta' => 'Długość', 'kody' => array( 'SWD-2627451' => '45 cm', 'SWD-2627551' => '55 cm' ),
			'opis' => '45 cm – wygodniejsza na siedząco, tuż przy otworze; 55 cm – większy zakres ruchu przynętą.' ),
		array( 'etykieta' => 'Wersja', 'kody' => array( '2009000101739' => '70SUL', '2009000101746' => '70XUL' ), 'opis' => '' ),
		array( 'etykieta' => 'Wersja', 'kody' => array( 'LAR-PS63UL' => '63 cm UL', 'LAR-PS83L' => '83 cm L' ), 'opis' => '' ), // 2026-12-15
	);
}
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product instanceof WC_Product || ! ( $sku = $product->get_sku() ) ) return;
	foreach ( pbfish_odmiany_grupy() as $g ) {
		if ( ! isset( $g['kody'][ $sku ] ) ) continue;
		$h = '';
		foreach ( $g['kody'] as $k => $et ) {
			$k = (string) $k; // kody z samych cyfr (Larus) PHP zamienia w kluczach tablicy na liczby
			$id = wc_get_product_id_by_sku( $k ); $p = $id ? wc_get_product( $id ) : null;
			if ( ! $p || 'publish' !== $p->get_status() ) continue;
			$cena = wp_strip_all_tags( wc_price( wc_get_price_to_display( $p ) ) ) . ( $p->is_in_stock() ? '' : ' · brak' );
			$h .= $k === $sku
				? '<span class="pb-odm-b on" aria-current="true"><b>' . esc_html( $et ) . '</b><small>' . esc_html( $cena ) . '</small></span>'
				: '<a class="pb-odm-b" href="' . esc_url( get_permalink( $id ) ) . '"><b>' . esc_html( $et ) . '</b><small>' . esc_html( $cena ) . '</small></a>';
		}
		if ( substr_count( $h, 'pb-odm-b' ) < 2 ) return;
		echo '<div class="pb-odm"><span class="pb-odm-l">' . esc_html( $g['etykieta'] ) . ':</span><div class="pb-odm-r">' . $h . '</div>'
			. ( $g['opis'] ? '<p class="pb-odm-o">' . esc_html( $g['opis'] ) . '</p>' : '' ) . '</div>';
		return;
	}
}, 12 );
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return; ?>
<style>.pb-odm{margin:6px 0 12px}.pb-odm-l{display:block;font-size:13px;font-weight:600;color:#2b3a42;margin-bottom:6px}
.pb-odm-r{display:flex;flex-wrap:wrap;gap:8px}.pb-odm-b{display:inline-flex;flex-direction:column;align-items:center;min-width:92px;padding:6px 14px;border:1.5px solid #c9d6de;border-radius:10px;color:#0b4f6c;text-decoration:none;line-height:1.25;background:#fff}
.pb-odm-b b{font-size:15px}.pb-odm-b small{font-size:12px;color:#5d6f78}.pb-odm-b:hover{border-color:#0b4f6c}
.pb-odm-b.on{border-color:#0b4f6c;box-shadow:0 0 0 1px #0b4f6c;background:#eef5f9}.pb-odm-o{font-size:13px;color:#5d6f78;margin:8px 0 0;line-height:1.45}</style>
<?php } );

// Strona po zamówieniu (2026-12-27, właściciel): krok „Zamówienie gotowe” → „Dziękujemy za zamówienie” (tylko na tej stronie).
add_filter( 'gettext_flatsome', function ( $t, $text ) {
	if ( $text !== 'Order Complete' || is_admin() || ! did_action( 'wp' ) || ! function_exists( 'is_order_received_page' ) ) return $t;
	return is_order_received_page() ? 'Dziękujemy za zamówienie' : $t;
}, 10, 2 );
