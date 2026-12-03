<?php
/**
 * Apaczka.pl (wtyczka Alsendo Connect): dane nadawcy, konto do zwrotu pobrań, zawartość przesyłki.
 * Uruchamiane przez server/apply.sh:  wp eval-file /setup/apaczka.php   (klucze API wpisuje właściciel w panelu - tu ich nie ma)
 * Adres nadawcy/zwrotów na etykiecie: Wallenroda 10/01/24. FAKTYCZNY ODBIÓR KURIERA: ul. Jasna 1, 11-520 Ryn – ustalenie
 * z kierowcą InPost (API Apaczki nie przekazuje osobnego adresu odbioru). Przy zmianie kierowcy: poinformować go albo
 * zmienić tu sender_* na Jasna 1 (wtedy Jasna będzie też na etykiecie).
 * Zawartość przesyłki: numer zamówienia; mu-plugin dopisuje przed nim „PB Fish – zamówienie nr” (tylko dla Apaczki).
 */
$NADAWCA = array(
	'sender_company_name'        => 'Online Trade Services Kamil Kaluga',
	'sender_first_name'          => 'Kamil',
	'sender_last_name'           => 'Kaluga',
	'sender_contact_person'      => 'Kamil Kaluga',
	'sender_street'              => 'Konrada Wallenroda',
	'sender_building_number'     => '10',
	'sender_apartment_number'    => '01/24',
	'sender_postal_code'         => '11-520',
	'sender_city'                => 'Ryn',
	'sender_province'            => 'warmińsko-mazurskie',
	'sender_country'             => 'PL',
	'sender_phone'               => '797878356',
	'sender_email'               => 'sklep@pbfish.pl',
	'sender_is_residential'      => 'no',
	'sender_bank_account_number' => '74249000050000450079460961', // Alior - zwrot pobrań (to samo konto co przelewy)
	'package_contents'           => 'order_id',                   // + dopisek „PB Fish – zamówienie nr” w mu-plugin
	'declared_content_auto'      => 'no',                         // bez deklarowanej wartości (ubezpieczenie podnosiło cenę); pobranie: wtyczka i tak bierze sumę zamówienia
	'declared_content'           => '0',
	'shipping_method'            => 'POINT',   // nadanie w punkcie/Paczkomacie - bez zamawiania podjazdu kuriera (kierowca InPost i tak odbiera z Jasnej 1)
	// 'dispath_point_inpost'    => 'RYN…',    // TODO: kod domyślnego punktu nadawczego InPost w Rynie (poda właściciel)
	// Domyślna paczka (przynęty i drobne): 20 x 10 x 10 cm, 1 kg. Zamówienie z wędką: 80 x 8 x 8 cm, 1 kg (mu-plugin).
	'package_length'             => '20',
	'package_width'              => '10',
	'package_height'             => '10',
	'package_weight'             => '1',   // pole w formularzu Apaczki przyjmuje tylko pełne kg (0,5 blokowało zapis zamówienia)
);
foreach ( $NADAWCA as $k => $v ) update_option( 'alsendo_connect_settings_general_' . $k, $v );

// Ta wersja wtyczki bierze nadawcę z SZABLONU NADAWCY (stare pola sender_* są ignorowane): szablon „PB Fish” jako domyślny.
if ( class_exists( 'Inspire_Labs\Alsendo_Connect\Sender_Template_Manager' ) ) {
	$m   = \Inspire_Labs\Alsendo_Connect\Sender_Template_Manager::get_instance();
	$ist = 0;
	foreach ( $m->get_data() as $id => $t ) if ( ( $t['template_slug'] ?? '' ) === 'pb-fish' ) $ist = (int) $id;
	$tpl = array( 'id' => $ist, 'name' => 'PB Fish', 'is_residential' => '0', 'country' => 'PL' );
	foreach ( array( 'company_name', 'first_name', 'last_name', 'street', 'building_number', 'apartment_number', 'postal_code', 'province', 'city', 'contact_person', 'phone', 'email', 'bank_account_number' ) as $k ) $tpl[ $k ] = $NADAWCA[ 'sender_' . $k ];
	$m->save( $tpl );
	update_option( 'alsendo_connect_settings_general_select_sender_template', 'pb-fish' );
}
WP_CLI::success( 'Apaczka: dane nadawcy, konto do pobrań i zawartość przesyłki ustawione.' );
