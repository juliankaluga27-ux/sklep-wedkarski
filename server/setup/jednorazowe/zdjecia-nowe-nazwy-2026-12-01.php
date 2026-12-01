<?php
/**
 * Jednorazowo (2026-12-01): oczyszczone zdjęcia (bez logo i VENDACE) jako NOWE załączniki z polskimi nazwami,
 * żeby przeglądarki nie pokazywały starych kopii z pamięci. Podmienia zdjęcia w produktach i usuwa stare załączniki.
 * Uruchomienie: wp eval-file /setup/jednorazowe/zdjecia-nowe-nazwy-2026-12-01.php
 */
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$MAPA = array(
	104 => 'cykada-vib-iron-wolf-zander-master-63-mm.png',
	96  => 'wedka-podlodowa-iron-wolf-s-spot-61-cm.jpg',
	92  => 'wedka-podlodowa-iron-wolf-s2-spot-71-cm.jpg',
	94  => 'wedka-podlodowa-iron-wolf-s-spot-c-60-cm.jpg',
	88  => 'wedka-podlodowa-iron-wolf-muikko-ul-75-cm.jpg',
	90  => 'wedka-podlodowa-iron-wolf-multi-ice-hard-75-cm.jpg',
	86  => 'wedka-podlodowa-iron-wolf-ice-compact-ml-60-cm.jpg',
	98  => 'kolowrotek-iron-wolf-ultra-800.png',
);
foreach ( $MAPA as $old => $nazwa ) {
	$plik = get_attached_file( $old );
	if ( ! $plik || ! file_exists( $plik ) ) { WP_CLI::log( "  pomijam #$old (brak)" ); continue; }
	$tmp = wp_tempnam( $nazwa ); copy( $plik, $tmp );
	$alt = get_post_meta( $old, '_wp_attachment_image_alt', true );
	$new = media_handle_sideload( array( 'name' => $nazwa, 'tmp_name' => $tmp ), 0, $alt );
	if ( is_wp_error( $new ) ) { WP_CLI::warning( $new->get_error_message() ); continue; }
	update_post_meta( $new, '_wp_attachment_image_alt', $alt );
	// produkty i warianty z tym zdjęciem (główne lub w galerii)
	foreach ( wc_get_products( array( 'limit' => -1, 'type' => array( 'simple', 'variable', 'variation' ), 'status' => array( 'publish', 'draft', 'private' ) ) ) as $p ) {
		$zm = false;
		if ( (int) $p->get_image_id() === $old ) { $p->set_image_id( $new ); $zm = true; }
		$g = $p->get_gallery_image_ids();
		if ( in_array( $old, array_map( 'intval', $g ), true ) ) { $p->set_gallery_image_ids( array_map( function ( $i ) use ( $old, $new ) { return (int) $i === $old ? $new : $i; }, $g ) ); $zm = true; }
		if ( $zm ) { $p->save(); WP_CLI::log( "  {$p->get_name()}: #$old → #$new ($nazwa)" ); }
	}
	wp_delete_attachment( $old, true );
}
WP_CLI::success( 'Zdjęcia podmienione.' );
