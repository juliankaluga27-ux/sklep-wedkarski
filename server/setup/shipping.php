<?php
/**
 * Wysyłka i płatności pbfish.pl. Uruchamiane przez server/apply.sh:  wp eval-file /setup/shipping.php
 * Idempotentne: metody są aktualizowane po tytule, nie dublowane.
 */

// ---------- Ustawienia (zmieniaj tutaj) ----------
// Ceny BRUTTO, tak jak widzi je klient.
// Trzeci element: usługa apaczka.pl (wtyczka Alsendo Connect): 41 = InPost Paczkomat, 42 = InPost Kurier.
$WYSYLKA = array(
	'paczkomat' => array( 'InPost Paczkomat 24/7', 15, '41' ),
	'kurier'    => array( 'Kurier InPost', 17, '42' ),
	'pobranie'  => array( 'Kurier InPost – za pobraniem', 20, '42' ),
);
// Przelew tradycyjny: pusty numer konta = metoda wyłączona.
$KONTO = array(
	'account_name'   => 'Molly.pl, K. Wallenroda 10 lok. 01/24, 11-520 Ryn',
	'bank_name'      => 'Alior Bank',
	'account_number' => '74 2490 0005 0000 4500 7946 0961',
);
$VAT = 1.23;
$DARMOWA_OD = 199; // od 2026-12-03 (wcześniej 99) – zachęta do dokładania przynęt do wędek
// Wędki mieszczące się w Paczkomacie (dwuczęściowe, paczka 50 x 8 x 8 cm). Pozostałe wędki: paczka 80 x 8 x 8 cm,
// tylko kurier (największa skrytka Paczkomatu ma 64 cm). Decyzja właściciela 2026-12-03.
$WEDKI_PACZKOMAT = array( 'SWD-2627551' /* Ice Doctor 55 */, 'SWD-2627451' /* Ice Doctor 45 (2026-12-14) */, 'LAR-PS63UL', 'LAR-PS83L' /* Larus Platinum Spirit – 2 części (2026-12-15) */, 'MEZ-IWC2460ML' /* Ice Compact */, 'MEZ-MUL75H' /* Multi Ice Hard */, 'MEZ-BAL-M' /* Bałałajka */, '2009000101760' /* Larus Ice Bee */, '2009000101852' /* Larus Winter Catch */ ); // zł brutto (koszyk po rabatach) - Paczkomat i Kurier gratis, pobranie płatne // WooCommerce: koszty wysyłki wpisuje się netto

function pbs( $msg ) { WP_CLI::log( '  ' . $msg ); }

// ---------- Sprzedaż tylko w Polsce ----------
WP_CLI::log( '== Kraje' );
update_option( 'woocommerce_allowed_countries', 'specific' );
update_option( 'woocommerce_specific_allowed_countries', array( 'PL' ) );
update_option( 'woocommerce_ship_to_countries', '' );
update_option( 'woocommerce_default_customer_address', 'base' );
pbs( 'sprzedaż i wysyłka: tylko Polska' );

// ---------- Strefa Polska + metody ----------
WP_CLI::log( '== Wysyłka' );
$zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	if ( $z['zone_name'] === 'Polska' ) { $zone = new WC_Shipping_Zone( $z['id'] ); break; }
}
if ( ! $zone ) {
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'Polska' );
	$zone->set_zone_order( 1 );
	$zone->save();
	pbs( 'utworzono strefę Polska' );
}
$zone->set_locations( array( array( 'code' => 'PL', 'type' => 'country' ) ) );
$zone->save();

$istniejace = array();
foreach ( $zone->get_shipping_methods() as $m ) {
	$istniejace[ $m->get_title() ] = $m;
}
$ids = array();
$kolejnosc = 1;
foreach ( $WYSYLKA as $klucz => list( $tytul, $brutto, $usluga ) ) {
	if ( isset( $istniejace[ $tytul ] ) ) {
		$instance_id = $istniejace[ $tytul ]->get_instance_id();
		unset( $istniejace[ $tytul ] );
	} else {
		$instance_id = $zone->add_shipping_method( 'flat_rate' );
		pbs( "dodano metodę: $tytul" );
	}
	$netto = round( $brutto / $VAT, 4 );
	$opt = "woocommerce_flat_rate_{$instance_id}_settings";
	$paczkomat = ( $klucz === 'paczkomat' );
	// array_merge: zachowujemy inne pola dopisane przez wtyczki (np. szablony paczek Alsendo)
	update_option( $opt, array_merge( (array) get_option( $opt, array() ), array(
		'title'      => $tytul,
		'tax_status' => 'taxable',
		'cost'       => (string) $netto,
		// apaczka.pl: usługa do etykiety + mapa paczkomatów w koszyku
		'alsendo_connect_linked_api_shipping_method' => $usluga,
		'display_apaczka_map'                        => $paczkomat ? 'yes' : 'no',
		'supplier_apaczka_map'                       => 'INPOST',
		'only_cod_apaczka_map'                       => 'no',
	) ) );
	global $wpdb;
	$wpdb->update( "{$wpdb->prefix}woocommerce_shipping_zone_methods",
		array( 'method_order' => $kolejnosc++, 'is_enabled' => 1 ), array( 'instance_id' => $instance_id ) );
	$ids[ $klucz ] = $instance_id;
	pbs( sprintf( '%s: %s zł (netto %s)', $tytul, $brutto, $netto ) );
}
// Inne (stare) metody w strefie Polska – usuwamy.
foreach ( $istniejace as $tytul => $m ) {
	$zone->delete_shipping_method( $m->get_instance_id() );
	pbs( "usunięto starą metodę: $tytul" );
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
// Identyfikatory dla mu-plugina (pobranie tylko z COD, kod paczkomatu).
update_option( 'pbfish_shipping_ids', $ids, false );
update_option( 'pbfish_darmowa_od', $DARMOWA_OD, false );
pbs( "darmowa dostawa (Paczkomat, Kurier) od $DARMOWA_OD zł" );

// Wymiary paczki dla wędek (meta _pb_paczka; mu-plugin: Apaczka i blokada Paczkomatu w koszyku)
foreach ( wc_get_products( array( 'limit' => -1, 'category' => array( 'wedki-podlodowe' ), 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	$wym = in_array( $p->get_sku(), $WEDKI_PACZKOMAT, true ) ? '50x8x8' : '80x8x8';
	if ( $p->get_meta( '_pb_paczka' ) !== $wym ) { $p->update_meta_data( '_pb_paczka', $wym ); $p->save(); }
}
pbs( 'wędki w Paczkomacie (50x8x8): ' . implode( ', ', $WEDKI_PACZKOMAT ) . '; pozostałe 80x8x8 - tylko kurier' );

// ---------- Płatności ----------
WP_CLI::log( '== Płatności' );
// Za pobraniem – tylko przy metodzie "Kurier InPost – za pobraniem".
update_option( 'woocommerce_cod_settings', array(
	'enabled'            => 'yes',
	'title'              => 'Płatność przy odbiorze (pobranie)',
	'description'        => 'Zapłacisz kurierowi gotówką lub kartą przy odbiorze paczki.',
	'instructions'       => 'Zapłacisz kurierowi przy odbiorze paczki.',
	'enable_for_methods' => array( 'flat_rate:' . $ids['pobranie'] ),
	'enable_for_virtual' => 'no',
) );
pbs( 'pobranie: włączone tylko dla kuriera za pobraniem' );

// Przelew tradycyjny
$bacs_on = $KONTO['account_number'] !== '';
update_option( 'woocommerce_bacs_settings', array(
	'enabled'      => $bacs_on ? 'yes' : 'no',
	'title'        => 'Przelew tradycyjny',
	'description'  => 'Dane do przelewu otrzymasz po złożeniu zamówienia i w e-mailu. W tytule wpisz numer zamówienia. Wysyłamy po zaksięgowaniu wpłaty.',
	'instructions' => 'W tytule przelewu wpisz numer zamówienia. Wyślemy paczkę po zaksięgowaniu wpłaty (zwykle 1 dzień roboczy).',
) );
update_option( 'woocommerce_bacs_accounts', $bacs_on ? array( array(
	'account_name'   => $KONTO['account_name'],
	'account_number' => $KONTO['account_number'],
	'bank_name'      => $KONTO['bank_name'],
	'sort_code'      => '',
	'iban'           => '',
	'bic'            => '',
) ) : array() );
pbs( $bacs_on ? 'przelew tradycyjny: włączony' : 'przelew tradycyjny: WYŁĄCZONY (brak numeru konta w shipping.php)' );

// Czek – wyłączony
$cheque = get_option( 'woocommerce_cheque_settings', array() );
$cheque['enabled'] = 'no';
update_option( 'woocommerce_cheque_settings', $cheque );

WP_CLI::success( 'Wysyłka i płatności ustawione.' );
