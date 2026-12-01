<?php
/**
 * Magazyn: zarządzanie stanem na poziomie SKU (produkt prosty / wariant), stan początkowy, wagi wysyłkowe,
 * adres feedu dla narzędzia Allegro. Uruchamiane przez server/apply.sh:  wp eval-file /setup/magazyn.php
 *
 * TYLKO RAZ dla każdego SKU: włącza zarządzanie stanem i wpisuje stan początkowy z faktury Straideris STR 20262163
 * (sklep przed startem, nic nie sprzedano). Później stany zmienia sklep, panel i narzędzie Allegro (REST API) -
 * ten skrypt ich NIE nadpisuje (pomija SKU, które mają już włączone zarządzanie stanem).
 * Wagi: szacunkowe wagi paczki wg kategorii, wpisywane tylko gdy pole wagi jest puste.
 */

$STAN_POCZATKOWY = array( // SKU => sztuk (faktura STR 20262163, 2026-11-25)
	'BL-DL04TG' => 3, 'BL-DL07TG' => 8, 'BL-DL11PMY' => 5, 'BL-DL11TG' => 5, 'BL-DL11TGX' => 5,
	'BL-RC04CS' => 5, 'BL-RC04SG' => 5, 'BL-RC07SGR' => 5, 'BL-RU07SC' => 5,
	'BL-SA06SB' => 5, 'BL-SA06SR' => 5, 'BL-SA06SRY' => 10,
	'BL-SW07CG' => 5, 'BL-SW07CR' => 5, 'BL-SW07MIX' => 5, 'BL-SW07SB' => 5, 'BL-TA07RY' => 5, 'BL-TA07SR' => 5,
	'BZ-4492NA' => 5, 'BZ-4492TB' => 10, 'BZ-4492TN' => 5, 'BZ-4492TX' => 5,
	'BZ-4593NA' => 5, 'BZ-4593NK' => 5, 'BZ-4593TN' => 10, 'BZ-4593TX' => 5,
	'DEZ-041-C' => 2, 'DEZ-045-C' => 1, 'DEZ-067-C' => 1,
	'MEZ-2627075-L' => 2, 'MEZ-BAL-M' => 20, 'MEZ-IWC2460ML' => 5, 'MEZ-IWM3075UL' => 5, 'MEZ-MUL75H' => 10,
	'MEZ-S2SPOT28' => 10, 'MEZ-SSPOT24C-MF' => 10, 'MEZ-SSPOT24MF' => 3,
	'RIT-UL080' => 2, 'SWD-2627551' => 12, 'VIB-042C' => 1, 'VIB-063H' => 5,
);
$WAGA_WG_KATEGORII = array( // kg z opakowaniem (szacunek)
	'wedki-podlodowe' => 0.35, 'kolowrotki-podlodowe' => 0.30, 'pudelka-wedkarskie' => 0.25,
	'balansowki' => 0.03, 'blachy-podlodowe' => 0.03, 'przynety-vib' => 0.03,
);

function pbm( $m ) { WP_CLI::log( '  ' . $m ); }
WP_CLI::log( '== Magazyn' );

update_option( 'woocommerce_manage_stock', 'yes' );

$ile = 0; $brak = array(); $widziane = array();
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ) ) ) as $p ) {
	$pozycje = $p->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $p->get_children() ) ) : array( $p );
	if ( $p->is_type( 'variable' ) && $p->get_manage_stock() ) { $p->set_manage_stock( false ); $p->save(); } // stan na poziomie wariantu

	// waga produktu (rodzic lub prosty), gdy pusta
	if ( ! $p->get_weight() ) {
		foreach ( $WAGA_WG_KATEGORII as $slug => $kg ) {
			if ( has_term( $slug, 'product_cat', $p->get_id() ) ) { $p->set_weight( (string) $kg ); $p->save(); break; }
		}
	}

	foreach ( $pozycje as $i ) {
		$sku = $i->get_sku();
		$widziane[] = $sku;
		if ( $i->get_manage_stock() ) continue; // już prowadzony - nie ruszamy
		if ( ! isset( $STAN_POCZATKOWY[ $sku ] ) ) { $brak[] = $sku ?: '#' . $i->get_id(); continue; }
		$i->set_manage_stock( true );
		$i->set_stock_quantity( $STAN_POCZATKOWY[ $sku ] );
		$i->set_backorders( 'no' );
		$i->save();
		$ile++;
	}
}
pbm( "zarządzanie stanem włączone (stan z faktury): $ile SKU" );
if ( $brak ) WP_CLI::warning( 'SKU bez stanu początkowego (ustaw w panelu): ' . implode( ', ', $brak ) );
$dup = array_filter( array_count_values( array_filter( $widziane ) ), function ( $n ) { return $n > 1; } );
if ( $dup ) WP_CLI::warning( 'Powtórzone SKU: ' . implode( ', ', array_keys( $dup ) ) );

// Adres feedu Allegro: losowy fragment w bazie (NIE w publicznym repozytorium).
if ( ! get_option( 'pbfish_feed_token' ) ) {
	update_option( 'pbfish_feed_token', bin2hex( random_bytes( 12 ) ), false );
	pbm( 'utworzono adres feedu Allegro' );
}
pbm( 'feed Allegro: ' . home_url( '/feed-allegro-' . get_option( 'pbfish_feed_token' ) . '.xml' ) );

WP_CLI::success( 'Magazyn gotowy.' );
