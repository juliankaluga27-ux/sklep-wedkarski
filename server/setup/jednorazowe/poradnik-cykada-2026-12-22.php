<?php
/**
 * Jednorazowo (2026-12-22): artykuł „Cykada na okonia spod lodu” (zlecenie 11, tekst GPT sprawdzony) – treść z setup/poradnik/cykada-na-okonia.html.
 * Obrazek: zdjęcie produktu ze sklepu (cykada VIB 63 mm srebrna, #912).
 * Ramka „Z poradnika”: tylko Przynęty VIB (bez wędek – karty S-Spot zachowują link do porównania). Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
$src  = file_get_contents( '/setup/poradnik/cykada-na-okonia.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'cykada-na-okonia';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) { set_post_thumbnail( $id, 912 ); }
update_post_meta( $id, 'rank_math_title', 'Cykada na okonia spod lodu – wybór i prowadzenie VIB' );
update_post_meta( $id, 'rank_math_description', 'Cykada na okonia spod lodu – sprawdź, jak dobrać wagę i kolor, prowadzić VIB przy dnie i rozpoznać delikatne branie w opadzie.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'cykada na okonia' );
$t = get_term_by( 'slug', 'przynety-vib', 'product_cat' );
update_post_meta( $id, '_pb_kategorie_produktow', $t ? array( (int) $t->term_id ) : array() );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
