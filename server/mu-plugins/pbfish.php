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
		.product-small .price { font-size:1.05em; }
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
