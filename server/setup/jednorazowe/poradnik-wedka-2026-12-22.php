<?php
/**
 * Jednorazowo (2026-12-22): artykuł „Wędka podlodowa na okonia” (zlecenie 04, tekst GPT sprawdzony) – treść z setup/poradnik/wedka-podlodowa-na-okonia.html.
 * Obrazek: zdjęcie złożonych wędek Larus Platinum Spirit (#1449).
 * Ramka „Z poradnika”: Wędki (karty S-Spot zachowują porównanie – pbfish_poradnik_dla preferuje artykuł o danym produkcie). Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
$src  = file_get_contents( '/setup/poradnik/wedka-podlodowa-na-okonia.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'wedka-podlodowa-na-okonia';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) { set_post_thumbnail( $id, 1449 ); }
update_post_meta( $id, 'rank_math_title', 'Wędka podlodowa na okonia – długość, moc i szczytówka' );
update_post_meta( $id, 'rank_math_description', 'Jaka wędka podlodowa na okonia sprawdzi się przy mormyszce, błystce lub cykadzie? Dobierz długość, moc i kołowrotek do swojego sposobu łowienia.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'wędka podlodowa na okonia' );
$ids = array();
foreach ( array( 'wedki-podlodowe', 'wedki-iron-wolf', 'wedki-larus' ) as $s ) { $t = get_term_by( 'slug', $s, 'product_cat' ); if ( $t ) $ids[] = (int) $t->term_id; }
update_post_meta( $id, '_pb_kategorie_produktow', $ids );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
