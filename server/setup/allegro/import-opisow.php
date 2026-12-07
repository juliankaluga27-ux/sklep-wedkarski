<?php
/**
 * Unikalne tytuły i opisy na Allegro (inne niż w sklepie) → meta produktu _pb_allegro_tytul / _pb_allegro_opis.
 * Feed Allegro (mu-plugins/pbfish-feed.php) używa ich zamiast nazwy i opisu ze sklepu.
 * Źródło: plik .md z sekcjami „## SKU — tytuł” + blok <![CDATA[ … ]]> z HTML opisu.
 * Uruchomienie: wp eval-file /setup/allegro/import-opisow.php /setup/allegro/opisy-2026-12-07.md
 */
$plik = $args[0] ?? '';
if ( ! is_readable( $plik ) ) { WP_CLI::error( "Brak pliku: $plik" ); }
$s = file_get_contents( $plik );
preg_match_all( '/^## (\S+) — (.+?)\s*$\s*<!\[CDATA\[(.*?)\]\]>/msu', $s, $m, PREG_SET_ORDER );
foreach ( $m as $r ) {
	list( , $sku, $tytul, $opis ) = $r;
	$id = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) { WP_CLI::warning( "brak SKU $sku" ); continue; }
	$p = wc_get_product( $id ); if ( $p->is_type( 'variation' ) ) $id = $p->get_parent_id();
	if ( mb_strlen( $tytul ) > 75 ) WP_CLI::warning( "$sku: tytuł ma " . mb_strlen( $tytul ) . ' znaków (Allegro: max 75)' );
	update_post_meta( $id, '_pb_allegro_tytul', trim( $tytul ) );
	update_post_meta( $id, '_pb_allegro_opis', trim( $opis ) );
	WP_CLI::log( "#$id $sku: " . trim( $tytul ) . ' (' . mb_strlen( trim( $tytul ) ) . ' zn., opis ' . mb_strlen( wp_strip_all_tags( $opis ) ) . ' zn.)' );
}
