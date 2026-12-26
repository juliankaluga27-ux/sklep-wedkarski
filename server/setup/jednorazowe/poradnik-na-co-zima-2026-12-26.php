<?php
/**
 * Jednorazowo (2026-12-22): artykuł „Na co łowić okonie zimą” (zlecenie 13, tekst GPT sprawdzony) – treść z setup/poradnik/na-co-lowic-okonie-zima.html.
 * Obrazek: blaszka Iron Wolf Swing (#494).
 * Ramka „Z poradnika”: balansówki + blaszki (karty z filmem i tak jej nie pokazują; bez VIB – karty cykad zostają przy artykule o cykadzie).
 */
defined( 'ABSPATH' ) || exit;
$src  = file_get_contents( '/setup/poradnik/na-co-lowic-okonie-zima.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'na-co-lowic-okonie-zima';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) { set_post_thumbnail( $id, 494 ); }
update_post_meta( $id, 'rank_math_title', 'Na co łowić okonie zimą? Porównanie 4 przynęt podlodowych' );
update_post_meta( $id, 'rank_math_description', 'Sprawdź, na co łowić okonie zimą. Porównaj mormyszkę, blaszkę, balansówkę i cykadę. Zobacz, kiedy zmienić przynętę, a kiedy przejść do innego otworu.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'na co łowić okonie zimą' );
$k = array(); foreach ( array( 'balansowki', 'blachy-podlodowe' ) as $sl ) { $t = get_term_by( 'slug', $sl, 'product_cat' ); if ( $t ) $k[] = (int) $t->term_id; }
update_post_meta( $id, '_pb_kategorie_produktow', $k );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
