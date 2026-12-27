<?php
/**
 * Jednorazowo (2026-12-27): artykuł „Sprzęt podlodowy na okonia” (zlecenie 12, tekst GPT sprawdzony) – treść z setup/poradnik/sprzet-podlodowy-na-okonia.html.
 * Obrazek: wędkarz na zamarzniętym jeziorze (#111).
 * Ramka „Z poradnika”: akcesoria (pudełka, noże, torby, rękawice).
 */
defined( 'ABSPATH' ) || exit;
$src  = file_get_contents( '/setup/poradnik/sprzet-podlodowy-na-okonia.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'sprzet-podlodowy-na-okonia';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) { set_post_thumbnail( $id, 111 ); }
update_post_meta( $id, 'rank_math_title', 'Sprzęt podlodowy na okonia – lista na pierwsze wyjście' );
update_post_meta( $id, 'rank_math_description', 'Kompletujesz sprzęt podlodowy na okonia? Sprawdź, co kupić, co pożyczyć i co spakować. Skorzystaj z listy 14 punktów do odhaczenia przed wyjazdem.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'sprzęt podlodowy' );
$k = array(); foreach ( array( 'akcesoria-wedkarskie', 'pudelka-wedkarskie', 'noze-do-swidrow', 'torby-wedkarskie', 'rekawice-wedkarskie' ) as $sl ) { $t = get_term_by( 'slug', $sl, 'product_cat' ); if ( $t ) $k[] = (int) $t->term_id; }
update_post_meta( $id, '_pb_kategorie_produktow', $k );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
