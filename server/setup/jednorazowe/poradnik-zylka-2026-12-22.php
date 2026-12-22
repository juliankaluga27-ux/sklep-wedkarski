<?php
/**
 * Jednorazowo (2026-12-22): artykuł „Jaka żyłka na okonia spod lodu” (zlecenie 08, tekst GPT sprawdzony) – treść z setup/poradnik/jaka-zylka-na-okonia-spod-lodu.html.
 * Obrazek: zdjęcie kołowrotka Microlite 800 ze szpulą plecionki (#902).
 * Ramka „Z poradnika”: Kołowrotki (karty kołowrotków dalej pokazują artykuł o kołowrotku – opisuje je). Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
$src  = file_get_contents( '/setup/poradnik/jaka-zylka-na-okonia-spod-lodu.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'jaka-zylka-na-okonia-spod-lodu';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) { set_post_thumbnail( $id, 902 ); }
update_post_meta( $id, 'rank_math_title', 'Jaka żyłka na okonia spod lodu? Średnice i dobór linki' );
update_post_meta( $id, 'rank_math_description', 'Sprawdź, jaka żyłka na okonia spod lodu pasuje do mormyszki, blaszki i cykady. Porównaj średnice w tabeli i zobacz, kiedy sięgnąć po plecionkę.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'jaka żyłka na okonia spod lodu' );
$t = get_term_by( 'slug', 'kolowrotki-podlodowe', 'product_cat' );
update_post_meta( $id, '_pb_kategorie_produktow', $t ? array( (int) $t->term_id ) : array() );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
