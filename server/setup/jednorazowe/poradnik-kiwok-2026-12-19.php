<?php
/**
 * Jednorazowo (2026-12-19): artykuł „Kiwok do wędki podlodowej” (zlecenie 10, tekst GPT sprawdzony) – treść z setup/poradnik/kiwok-do-wedki-podlodowej.html.
 * Obrazek: zdjęcie z domeny publicznej (BLM Alaska, Wikimedia Commons „A Casual Angler”), wgrywane z /z/ przy pierwszym uruchomieniu.
 * Ramka „Z poradnika”: Akcesoria (kiwok). Idempotentne (aktualizuje istniejący wpis po adresie).
 */
defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$src  = file_get_contents( '/setup/poradnik/kiwok-do-wedki-podlodowej.html' );
preg_match( '/<!-- tytuł: (.+?) -->/u', $src, $m );
$tresc = trim( preg_replace( '/^<!--.*?-->\s*/s', '', $src ) );
$slug  = 'kiwok-do-wedki-podlodowej';
$ist   = get_page_by_path( $slug, OBJECT, 'post' );
$kat   = get_term_by( 'slug', 'poradnik', 'category' );
$id = wp_insert_post( array( 'ID' => $ist ? $ist->ID : 0, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $m[1], 'post_name' => $slug,
	'post_content' => $tresc, 'post_category' => $kat ? array( (int) $kat->term_id ) : array(), 'post_author' => 1 ), true );
if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
if ( ! get_post_thumbnail_id( $id ) ) {
	$plik = '/z/wedkowanie-spod-lodu-krotka-wedka-podlodowa.jpg';
	if ( file_exists( $plik ) ) {
		$tmp = wp_tempnam( basename( $plik ) ); copy( $plik, $tmp );
		$a = media_handle_sideload( array( 'name' => basename( $plik ), 'tmp_name' => $tmp ), $id, 'Wędkowanie spod lodu – krótka wędka podlodowa' );
		if ( is_wp_error( $a ) ) { WP_CLI::error( $a->get_error_message() ); }
		update_post_meta( $a, '_wp_attachment_image_alt', 'Wędkowanie spod lodu – krótka wędka podlodowa w dłoni wędkarki siedzącej na zamarzniętym jeziorze' );
		wp_update_post( array( 'ID' => $a, 'post_excerpt' => 'Fot. BLM Alaska / Robben Taylor, domena publiczna (Wikimedia Commons)' ) );
		set_post_thumbnail( $id, $a );
	}
}
update_post_meta( $id, 'rank_math_title', 'Kiwok do wędki podlodowej – dobór, montaż i brania okonia' );
update_post_meta( $id, 'rank_math_description', 'Dobierz kiwok do wędki podlodowej, zamontuj go krok po kroku i sprawdź ugięcie nad przeręblem. Zobacz, jak rozpoznać branie okonia z podniesienia.' );
update_post_meta( $id, 'rank_math_focus_keyword', 'kiwok do wędki podlodowej' );
$t = get_term_by( 'slug', 'akcesoria-wedkarskie', 'product_cat' );
update_post_meta( $id, '_pb_kategorie_produktow', $t ? array( (int) $t->term_id ) : array() );
WP_CLI::log( "#$id " . get_permalink( $id ) . ' | obrazek ' . get_post_thumbnail_id( $id ) );
