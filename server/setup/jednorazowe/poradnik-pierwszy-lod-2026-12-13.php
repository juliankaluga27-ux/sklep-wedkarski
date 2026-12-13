<?php
/**
 * Jednorazowo (2026-12-13): artykuł „Okonie na pierwszym lodzie” (zlecenie 06, tekst GPT sprawdzony) – treść z setup/poradnik/okonie-na-pierwszym-lodzie.html.
 * Obrazek: #110 (Unsplash, licencja Unsplash). Ramka „Z poradnika”: balansówki, blachy, przynęty VIB. Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
$plik = '/setup/poradnik/okonie-na-pierwszym-lodzie.html';
$src  = file_get_contents( $plik );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'okonie-na-pierwszym-lodzie';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
set_post_thumbnail( $id, 110 );
update_post_meta( $id, 'rank_math_title', 'Okonie na pierwszym lodzie – gdzie i na co łowić?' );
update_post_meta( $id, 'rank_math_description', 'Okonie na pierwszym lodzie: gdzie szukać, czym łowić i jak prowadzić przynętę? Sprawdź sprzęt oraz zasady rozsądnego rozpoczęcia sezonu.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'okonie na pierwszym lodzie' );
$k = array();
foreach ( array( 'balansowki', 'blachy-podlodowe', 'przynety-vib' ) as $s ) { $t = get_term_by( 'slug', $s, 'product_cat' ); if ( $t ) $k[] = (int) $t->term_id; }
update_post_meta( $id, '_pb_kategorie_produktow', $k );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | kategorie produktów: ' . implode( ',', $k ) );
