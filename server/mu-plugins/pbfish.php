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
		.box-category .box-image img { object-fit:cover; }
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
