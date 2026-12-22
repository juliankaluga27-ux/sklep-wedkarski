<?php
/**
 * Jednorazowo (2026-12-22): artykuł „Mormyszka na okonia” (zlecenie 07, tekst GPT sprawdzony) – treść z setup/poradnik/mormyszka-na-okonia.html.
 * Obrazek: zdjęcie zestawu Lucky John na mormyszkę (#1200).
 * Ramka „Z poradnika”: bez kategorii (przy wędkach zabrałby miejsce ogólnemu artykułowi o wędce); link z artykułu o kiwoku. Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
$src  = file_get_contents( '/setup/poradnik/mormyszka-na-okonia.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'mormyszka-na-okonia';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) { set_post_thumbnail( $id, 1200 ); }
update_post_meta( $id, 'rank_math_title', 'Mormyszka na okonia – wybór i prowadzenie spod lodu' );
update_post_meta( $id, 'rank_math_description', 'Jaka mormyszka na okonia sprawdzi się na twojej głębokości? Dobierz masę, ustaw kiwok i naucz się rozpoznawać brania z ochotką i bez niej.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'mormyszka na okonia' );
update_post_meta( $id, '_pb_kategorie_produktow', array() );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
