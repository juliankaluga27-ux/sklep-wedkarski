<?php
/**
 * Plugin Name: PB Fish – llms.txt
 * Description: https://pbfish.pl/llms.txt – opis sklepu dla asystentów AI (format llmstxt.org, Markdown): firma, dostawa, zwroty, płatności,
 *              kategorie, marki, artykuły poradnika, produkty z ceną i dostępnością. Generowany z bieżącej treści; pamięć 1 h,
 *              czyszczona przy każdej zmianie wpisu/strony/produktu/stanu/ceny. Wersja 2026-12-13.
 */
defined( 'ABSPATH' ) || exit;

const PBFISH_LLMS_CACHE = 'pbfish_llms_txt';

add_action( 'parse_request', function () {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( '/llms.txt' !== $path ) return;
	$txt = get_transient( PBFISH_LLMS_CACHE );
	if ( false === $txt ) { $txt = pbfish_llms_txt(); set_transient( PBFISH_LLMS_CACHE, $txt, HOUR_IN_SECONDS ); }
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=3600' );
	echo $txt;
	exit;
}, 0 );

// czyszczenie przy zmianach treści, cen i stanów
$pbfish_llms_flush = function () { delete_transient( PBFISH_LLMS_CACHE ); };
foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock',
	'woocommerce_product_set_stock_status', 'woocommerce_update_product', 'woocommerce_update_product_variation', 'edited_product_cat', 'edited_product_brand' ) as $h ) {
	add_action( $h, $pbfish_llms_flush );
}

function pbfish_llms_jedna_linia( $s ) { return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) ); }

function pbfish_llms_txt() {
	$u = function ( $path ) { return home_url( $path ); };
	$prog = (int) get_option( 'pbfish_darmowa_od', 199 );
	$L = array();
	$L[] = '# PB Fish – sklep z przynętami i wędkami podlodowymi na okonia';
	$L[] = '';
	$L[] = '> PB Fish (pbfish.pl) to polski sklep internetowy specjalizujący się w sprzęcie do łowienia okoni spod lodu na jeziorach: balansówki, blaszki podlodowe, cykady VIB, wędki i kołowrotki podlodowe oraz akcesoria marek Iron Wolf, Larus (Litwa), Lucky John i Norfin. Prowadzi też poradnik o łowieniu okoni spod lodu.';
	$L[] = '';
	$L[] = '- Sprzedawca: Online Trade Services Kamil Kaluga, Rybical 139, 11-520 Ryn, Polska; NIP 8451866705';
	$L[] = '- Kontakt: sklep@pbfish.pl, tel. +48 797 878 356';
	$L[] = '- Wysyłka: InPost Paczkomat 15 zł, Kurier InPost 17 zł, Kurier za pobraniem 20 zł; darmowa dostawa (Paczkomat i Kurier) od ' . $prog . ' zł; produkty na stanie wysyłamy w 24 h w dni robocze; sprzedaż tylko na terenie Polski';
	$pl = array();
	foreach ( WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array() as $g ) if ( 'yes' === $g->enabled ) $pl[] = pbfish_llms_jedna_linia( $g->get_title() );
	if ( $pl ) $L[] = '- Płatności: ' . implode( ', ', $pl );
	$L[] = '- Zwroty: 14 dni od otrzymania bez podawania przyczyny';
	$L[] = '- Przedsprzedaż: część produktów jest „w drodze” – na stronie produktu podany jest czas wysyłki (np. do 7 dni)';
	$L[] = '';
	$L[] = '## Informacje';
	foreach ( array( 'o-nas' => 'O nas', 'dostawa-i-platnosci' => 'Dostawa i płatności', 'zwroty-i-reklamacje' => 'Zwroty i reklamacje', 'regulamin' => 'Regulamin', 'kontakt' => 'Kontakt' ) as $slug => $n ) {
		if ( get_page_by_path( $slug ) ) $L[] = '- [' . $n . '](' . $u( '/' . $slug . '/' ) . ')';
	}
	$L[] = '';
	$L[] = '## Kategorie produktów';
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $t ) {
		if ( in_array( $t->slug, array( 'uncategorized', 'bez-kategorii' ), true ) ) continue;
		$d = pbfish_llms_jedna_linia( get_term_meta( $t->term_id, 'rank_math_description', true ) );
		$L[] = '- [' . $t->name . '](' . get_term_link( $t ) . '): ' . $t->count . ' prod.' . ( $d ? ' – ' . $d : '' );
	}
	if ( taxonomy_exists( 'product_brand' ) ) {
		$L[] = '';
		$L[] = '## Marki';
		foreach ( get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true ) ) as $t ) $L[] = '- [' . $t->name . '](' . get_term_link( $t ) . ')';
	}
	$L[] = '';
	$L[] = '## Poradnik (łowienie okoni spod lodu)';
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 100 ) ) as $p ) {
		$d = pbfish_llms_jedna_linia( get_post_meta( $p->ID, 'rank_math_description', true ) ?: get_the_excerpt( $p ) );
		$L[] = '- [' . pbfish_llms_jedna_linia( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')' . ( $d ? ': ' . $d : '' );
	}
	$L[] = '';
	$L[] = '## Produkty (cena brutto PLN, dostępność – stan bieżący)';
	$q = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'visibility' => 'visible', 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	foreach ( $q as $p ) {
		$cena = $p->is_type( 'variable' ) ? ( $p->get_variation_price( 'min', true ) == $p->get_variation_price( 'max', true ) ? wc_format_decimal( $p->get_variation_price( 'min', true ), 2 ) : 'od ' . wc_format_decimal( $p->get_variation_price( 'min', true ), 2 ) ) : wc_format_decimal( wc_get_price_to_display( $p ), 2 );
		$d = function_exists( 'pbfish_przed_dni' ) ? pbfish_przed_dni( $p ) : 0;
		$dost = ! $p->is_in_stock() ? 'chwilowo niedostępny' : ( $d ? 'przedsprzedaż, wysyłka do ' . $d . ' dni' : 'dostępny, wysyłka 24 h' );
		$marka = $p->get_attribute( 'pa_marka' );
		$L[] = '- [' . pbfish_llms_jedna_linia( $p->get_name() ) . '](' . get_permalink( $p->get_id() ) . '): ' . $cena . ' zł; ' . $dost . ( $marka ? '; marka ' . $marka : '' );
	}
	$L[] = '';
	$L[] = '## Optional';
	$L[] = '- [Mapa strony](' . $u( '/sitemap_index.xml' ) . ')';
	$L[] = '- [Wszystkie produkty](' . $u( '/sklep/' ) . ')';
	return implode( "\n", $L ) . "\n";
}
