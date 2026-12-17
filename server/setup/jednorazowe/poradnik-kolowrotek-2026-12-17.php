<?php
/**
 * Jednorazowo (2026-12-17): artykuł „Jaki kołowrotek podlodowy” (zlecenie 09, tekst GPT sprawdzony) – treść z setup/poradnik/jaki-kolowrotek-podlodowy.html.
 * Obrazek: #321 (zdjęcie produktu Ultra 800). Ramka „Z poradnika”: kołowrotki. Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
$plik = '/setup/poradnik/jaki-kolowrotek-podlodowy.html';
$src  = file_get_contents( $plik );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'jaki-kolowrotek-podlodowy';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
set_post_thumbnail( $id, 321 );
update_post_meta( $id, 'rank_math_title', 'Jaki kołowrotek podlodowy na okonia? Porównanie' );
update_post_meta( $id, 'rank_math_description', 'Sprawdź, jaki kołowrotek podlodowy wybrać na okonia. Porównaj stałą szpulę, inline i multiplikator. Dobierz hamulec, linkę i zestaw do przynęty.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'jaki kołowrotek podlodowy' );
$k = array();
foreach ( array( 'kolowrotki-podlodowe' ) as $s ) { $t = get_term_by( 'slug', $s, 'product_cat' ); if ( $t ) $k[] = (int) $t->term_id; }
update_post_meta( $id, '_pb_kategorie_produktow', $k );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | kategorie produktów: ' . implode( ',', $k ) );
