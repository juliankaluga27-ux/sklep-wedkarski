<?php
/**
 * Plugin Name: PB Fish – poprawki sklepu
 * Description: Zmiany wyglądu i działania sklepu pbfish.pl utrzymywane w repozytorium sklep-wedkarski (server/mu-plugins).
 */

defined( 'ABSPATH' ) || exit;

// Karta produktu: bez zakładek "Informacje dodatkowe" i "Opinie" (specyfikacja jest w opisie).
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	unset( $tabs['additional_information'], $tabs['reviews'] );
	return $tabs;
}, 98 );

// Opinie wyłączone w całym sklepie.
add_filter( 'pre_option_woocommerce_enable_reviews', fn() => 'no' );
add_filter( 'comments_open', fn( $open, $post_id ) => get_post_type( $post_id ) === 'product' ? false : $open, 10, 2 );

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
add_action( 'flatsome_category_title', function () {
	if ( is_product_category() || is_shop() ) {
		echo '<h1 class="pb-cat-title">' . esc_html( woocommerce_page_title( false ) ) . '</h1>';
	}
}, 15 );
