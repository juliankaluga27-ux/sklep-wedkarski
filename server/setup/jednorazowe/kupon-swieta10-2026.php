<?php
/**
 * Jednorazowo (2026-12-12): kupon SWIETA10 – 10% na koszyk, do 31.12.2026 23:59 (Warszawa), bez zestawów
 * (kategoria Zestawy podlodowe + produkty z _pb_zestaw). Darmowa dostawa liczona po rabacie (bez zmian w shipping).
 * Skrócenie / wyłączenie: Marketing → Kupony → SWIETA10 (data wygaśnięcia albo kosz) – baner na stronie głównej znika razem z kuponem.
 * Uruchomienie: docker compose run --rm cli wp eval-file /setup/jednorazowe/kupon-swieta10-2026.php
 */
defined( 'ABSPATH' ) || exit;

$kod = 'swieta10';
$id  = wc_get_coupon_id_by_code( $kod );
$c   = new WC_Coupon( $id ?: 0 );
if ( ! $id ) $c->set_code( $kod );

$kat = get_term_by( 'slug', 'zestawy-podlodowe', 'product_cat' );
$zestawy = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pb_zestaw' ) );
if ( $kat ) $zestawy = array_merge( $zestawy, get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
	'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $kat->term_id ) ) ) ) );
$zestawy = array_values( array_unique( array_map( 'intval', $zestawy ) ) );

$c->set_description( 'Święta 2026: -10% na zakupy (bez zestawów), do 31.12.2026. Baner na stronie głównej widoczny, dopóki kupon aktywny.' );
$c->set_discount_type( 'percent' );
$c->set_amount( 10 );
$c->set_date_expires( ( new DateTime( '2026-12-31 23:59:59', new DateTimeZone( 'Europe/Warsaw' ) ) )->getTimestamp() );
$c->set_free_shipping( false );
$c->set_individual_use( true );
$c->set_exclude_sale_items( false );
$c->set_excluded_product_categories( $kat ? array( (int) $kat->term_id ) : array() );
$c->set_excluded_product_ids( $zestawy );
$c->set_usage_limit( 0 );
$c->set_usage_limit_per_user( 0 );
$c->set_status( 'publish' );
$c->save();

WP_CLI::log( sprintf( 'Kupon %s #%d: %s%%, wygasa %s, wykluczone: kategoria %s + %d produktów (%s)',
	strtoupper( $c->get_code() ), $c->get_id(), $c->get_amount(), $c->get_date_expires()->date_i18n( 'Y-m-d H:i' ),
	$kat ? $kat->name : '-', count( $zestawy ), implode( ',', $zestawy ) ) );
