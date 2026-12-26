<?php
/**
 * Konfiguracja wyglądu i treści sklepu pbfish.pl (Flatsome + WooCommerce).
 * Uruchamiane przez server/apply.sh:  wp eval-file /setup/design.php
 * Można uruchamiać wielokrotnie - wynik jest ten sam (strony i menu są aktualizowane, nie dublowane).
 */

// ---------- Dane sklepu (zmieniaj tylko tutaj) ----------
$C = array(
	'SKLEP'                => 'PB Fish',
	'SKLEP_URL'            => 'pbfish.pl',
	'WLASCICIEL'           => 'Kamil Kaluga',
	'FIRMA'                => 'Online Trade Services Kamil Kaluga',
	'ADRES_SIEDZIBY'       => 'Rybical 139, 11-520 Ryn',
	'ADRES_KORESPONDENCJI' => 'ul. Konrada Wallenroda 10 lok. 01/24, 11-520 Ryn',
	'NIP'                  => '8451866705',
	'REGON'                => '280544036',
	'TEL'                  => '+48 797 878 356',
	'TEL_LINK'             => '+48797878356',
	'EMAIL'                => 'sklep@pbfish.pl', // ImprovMX (odbiór → Gmail właściciela) + Brevo (wysyłka), od 2026-12-02
	'GODZINY'              => '9:00–17:00',
	'CZAS_WYSYLKI'         => '24 h',
	'DATA'                 => '1 grudnia 2026 r.',
	// Przelewy24: true dopiero gdy płatność działa (czekamy na odpowiedź P24 w sprawie konta, 2026-12-01)
	'P24'                  => true, // 2026-12-15: Przelewy24 przez interfejs Dotpay (pbfish-p24.php), test 1 zł OK
	// 2026-12-26: własne konto P24 pbfish (440812, wtyczka woo-przelewy24; IP serwera 179.198.198.241 w panelu P24) zamiast Dotpay (konto 167407 wspólne z molly.pl).
	// false = powrót do Dotpay (pbfish-p24.php zostaje – obsługuje też potwierdzenia starszych zamówień).
	'P24_WLASNE'           => true,
);
$p24 = ! empty( $C['P24'] );
$p24_wlasne = $p24 && ! empty( $C['P24_WLASNE'] ) && get_option( 'p24_merchant_id' ) && get_option( 'p24_crc_key' ) && get_option( 'p24_reports_key' );
$C['PLATNOSC_Z_GORY'] = $p24 ? 'z góry (Przelewy24, przelew tradycyjny)' : 'z góry (przelew tradycyjny)';
$C['P24_POZYCJA']     = $p24 ? '<li><strong>Przelewy24</strong> – BLIK, szybki przelew, karta płatnicza. Wysyłamy od razu po opłaceniu.</li>' : '';
$C['P24']             = $p24 ? '1' : '';

// Zdjęcia na banery (Unsplash / CC0 - użycie komercyjne bez opłat).
$BANERY = array(
	'IMG_BANER1' => array( 'https://images.unsplash.com/photo-1742451866569-5bfb25d2e16c?w=2000&q=80&fm=jpg', 'wedkarz-podlodowy-pbfish.jpg', 'Wędkarz łowiący spod lodu' ),
	'IMG_BANER2' => array( 'https://images.unsplash.com/photo-1702086465743-a7d4b6502067?w=2000&q=80&fm=jpg', 'lowienie-na-zamarznietym-jeziorze.jpg', 'Wędkarz na zamarzniętym jeziorze' ),
	'IMG_BANER3' => array( 'https://images.unsplash.com/photo-1771596703839-f0cbdb32d65a?w=2000&q=80&fm=jpg', 'zamarzniete-jezioro-o-wschodzie.jpg', 'Zamarznięte jezioro o wschodzie słońca' ),
	// Licencja CC0 (Wikimedia Commons: File:Jezioro_Pamiątkowskie_zima.jpg) - wybór właściciela 2026-12-01, 1. slajd
	'IMG_BANER5' => array( 'https://upload.wikimedia.org/wikipedia/commons/8/8c/Jezioro_Pami%C4%85tkowskie_zima.jpg', 'jezioro-zima-szron-las.jpg', 'Zamarznięte jezioro w oszronionym lesie' ),
	'IMG_BANER6' => array( 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/17/Snow_covers_Hyatt_Lake_%2854338664468%29.jpg/1920px-Snow_covers_Hyatt_Lake_%2854338664468%29.jpg', 'zasniezone-jezioro-las-zima.jpg', 'Zaśnieżone jezioro i las zimą' ), // Commons, domena publiczna (BLM Oregon & Washington) – baner świąteczny 2026
	'IMG_BANER4' => array( 'https://images.unsplash.com/photo-1767450327248-004c05608993?w=2000&q=80&fm=jpg', 'jezioro-zima-mgla.jpg', 'Zimowe jezioro we mgle' ),
);

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

function pb( $msg ) { WP_CLI::log( '  ' . $msg ); }
function pb_fill( $text, $vars ) {
	foreach ( $vars as $k => $v ) $text = str_replace( '{{' . $k . '}}', $v, $text );
	return $text;
}
function pb_cat( $slug ) { return get_term_by( 'slug', $slug, 'product_cat' ); }

// ---------- 1. Kategorie ----------
WP_CLI::log( '== Kategorie' );
$podlodowe = pb_cat( 'wedkarstwo-podlodowe' );
if ( $podlodowe ) {
	update_option( 'default_product_cat', $podlodowe->term_id );
	$unc = pb_cat( 'uncategorized' );
	if ( $unc && $unc->term_id != $podlodowe->term_id ) { wp_delete_term( $unc->term_id, 'product_cat' ); pb( 'usunięto kategorię Uncategorized' ); }
}
// "Balansery" -> "Balansówki"
$old = pb_cat( 'balansery' );
$new = pb_cat( 'balansowki' );
if ( $old && ! $new ) {
	wp_update_term( $old->term_id, 'product_cat', array( 'name' => 'Balansówki', 'slug' => 'balansowki' ) );
	pb( 'kategoria Balansery -> Balansówki' );
} elseif ( $old && $new ) {
	foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $old->term_id ) ) ) ) as $pid ) {
		wp_remove_object_terms( $pid, $old->term_id, 'product_cat' );
		wp_add_object_terms( $pid, $new->term_id, 'product_cat' );
	}
	wp_delete_term( $old->term_id, 'product_cat' );
	pb( 'usunięto starą kategorię Balansery' );
}
// kolejność kategorii w menu i na stronie głównej
$order = array( 'balansowki' => 1, 'blachy-podlodowe' => 2, 'przynety-vib' => 3, 'wedki-podlodowe' => 4, 'kolowrotki-podlodowe' => 5, 'pudelka-wedkarskie' => 6, 'akcesoria-wedkarskie' => 6, 'noze-do-swidrow' => 7, 'zestawy-podlodowe' => 5 );
foreach ( $order as $slug => $o ) { $t = pb_cat( $slug ); if ( $t ) update_term_meta( $t->term_id, 'order', $o ); }
// miniatury kategorii = zdjęcie pierwszego produktu
foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) {
	if ( get_term_meta( $t->term_id, 'thumbnail_id', true ) ) continue;
	$p = get_posts( array( 'post_type' => 'product', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_thumbnail_id', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $t->term_id, 'include_children' => true ) ) ) );
	if ( $p ) { update_term_meta( $t->term_id, 'thumbnail_id', get_post_thumbnail_id( $p[0] ) ); pb( 'miniatura kategorii: ' . $t->name ); }
}

// Wędki: najważniejsza kategoria (pierwsza w menu i na stronie głównej) z podkategoriami marek.
// Wędka trafia do podkategorii marki na podstawie atrybutu Marka (pa_marka). Larus - gdy pojawią się produkty.
$wedki = pb_cat( 'wedki-podlodowe' );
$MARKI_WEDEK = array( 'Iron Wolf' => 'wedki-iron-wolf', 'Larus' => 'wedki-larus' );
if ( $wedki ) {
	foreach ( $MARKI_WEDEK as $marka => $slug ) {
		if ( ! pb_cat( $slug ) ) { wp_insert_term( $marka, 'product_cat', array( 'slug' => $slug, 'parent' => $wedki->term_id, 'description' => "Wędki podlodowe $marka." ) ); pb( "podkategoria Wędki → $marka" ); }
	}
	foreach ( wc_get_products( array( 'limit' => -1, 'category' => array( 'wedki-podlodowe' ), 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
		$m = $p->get_attribute( 'pa_marka' );
		if ( isset( $MARKI_WEDEK[ $m ] ) ) {
			$t = pb_cat( $MARKI_WEDEK[ $m ] );
			if ( ! in_array( $t->term_id, $p->get_category_ids() ) ) { $p->set_category_ids( array_merge( $p->get_category_ids(), array( $t->term_id ) ) ); $p->save(); }
		}
	}
}
// Kafelki kategorii: brakujące / usunięte zdjęcie → zdjęcie pierwszego produktu z kategorii
foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $t ) {
	$th = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
	if ( $th && get_post( $th ) ) continue;
	$pr = wc_get_products( array( 'limit' => 1, 'category' => array( $t->slug ), 'orderby' => 'date', 'order' => 'ASC' ) );
	if ( $pr && $pr[0]->get_image_id() ) { update_term_meta( $t->term_id, 'thumbnail_id', $pr[0]->get_image_id() ); pb( "zdjęcie kategorii: {$t->name}" ); }
}
foreach ( array( 'wedki-podlodowe', 'balansowki', 'blachy-podlodowe', 'przynety-vib', 'kolowrotki-podlodowe' ) as $i => $slug ) {
	$t = pb_cat( $slug ); if ( $t ) update_term_meta( $t->term_id, 'order', $i + 1 );
}

// ---------- 2. Atrybut "Na balansery" -> "Na balansówki" ----------
$o = get_term_by( 'slug', 'na-balansery', 'pa_metoda' );
$n = get_term_by( 'slug', 'na-balansowki', 'pa_metoda' );
if ( $o && ! $n ) { wp_update_term( $o->term_id, 'pa_metoda', array( 'name' => 'Na balansówki', 'slug' => 'na-balansowki' ) ); pb( 'filtr: Na balansówki' ); }
elseif ( $o && $n ) { wp_delete_term( $o->term_id, 'pa_metoda' ); }

// ---------- 3. Znaczniki produktów - usunięcie ----------
WP_CLI::log( '== Znaczniki' );
$tags = get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => false, 'fields' => 'ids' ) );
foreach ( $tags as $tid ) wp_delete_term( $tid, 'product_tag' );
pb( 'usunięto znaczników: ' . count( $tags ) );

// ---------- 4. Adresy produktów zgodne z nazwą (po zmianie na "balansówka") ----------
WP_CLI::log( '== Adresy produktów' );
foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'post_status' => 'any' ) ) as $p ) {
	$want = sanitize_title( $p->post_title );
	if ( strpos( $p->post_name, 'balanser' ) !== false && strpos( $want, 'balanser' ) === false ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_name' => $want ) ); // WordPress sam przekieruje stary adres
		pb( 'nowy adres: ' . $want );
	}
}

// ---------- 5. Ustawienia WooCommerce ----------
WP_CLI::log( '== WooCommerce' );
update_option( 'woocommerce_enable_reviews', 'yes' ); // opinie tylko od kupujących (mu-plugins/pbfish-opinie.php)
update_option( 'woocommerce_stock_format', 'no_amount' ); // bez liczby sztuk na karcie produktu (decyzja 2026-12-01)
update_option( 'woocommerce_checkout_phone_field', 'required' ); // telefon obowiązkowy (kurier/Paczkomat potrzebują numeru)
// Konto klienta DOBROWOLNE (decyzja właściciela 2026-12-26, Baymard: wymuszanie konta = ok. 19–24% porzuceń): zakup jako gość zostaje,
// konto: jednym kliknięciem na stronie „Dziękujemy” (własna ramka, mu-plugins/pbfish-konto.php – blokowe delayed account creation nie działa na stronie Flatsome) albo rejestracja w okienku logowania / Moje konto (hasło ustawia klient z linku w mailu).
foreach ( array( 'woocommerce_enable_guest_checkout' => 'yes', 'woocommerce_enable_myaccount_registration' => 'yes', 'woocommerce_enable_delayed_account_creation' => 'no',
	'woocommerce_enable_signup_and_login_from_checkout' => 'no', 'woocommerce_registration_generate_password' => 'yes', 'woocommerce_registration_generate_username' => 'yes' ) as $k => $v ) {
	update_option( $k, $v );
}
update_option( 'woocommerce_email_from_name', 'PB Fish' );  // nadawca maili sklepu (Brevo przez FluentSMTP)
update_option( 'woocommerce_email_from_address', $C['EMAIL'] );
// Wygląd maili do klientów (2026-12-04): logo PNG (nie WebP – nie każda skrzynka je pokazuje), kolory sklepu, stopka z danymi
update_option( 'woocommerce_email_header_image', home_url( '/pbfish-logo-email-2.png' ) );
update_option( 'woocommerce_email_header_image_width', '220' );
update_option( 'woocommerce_email_header_alignment', 'center' );
update_option( 'woocommerce_email_base_color', '#0b4f6c' );
update_option( 'woocommerce_email_background_color', '#eef3f6' );
update_option( 'woocommerce_email_body_background_color', '#ffffff' );
update_option( 'woocommerce_email_text_color', '#2b3a42' );
update_option( 'woocommerce_email_footer_text_color', '#5d6f78' );
update_option( 'woocommerce_email_font_family', 'Helvetica' );
update_option( 'woocommerce_email_footer_text', 'PB Fish – przynęty i wędki podlodowe na okonia<br>tel. ' . $C['TEL'] . ' (pon.–pt. ' . $C['GODZINY'] . ') · <a href="mailto:' . $C['EMAIL'] . '">' . $C['EMAIL'] . '</a> · <a href="' . home_url( '/' ) . '">pbfish.pl</a><br>' . $C['FIRMA'] . ', ' . $C['ADRES_SIEDZIBY'] );
$cn = (array) get_option( 'woocommerce_customer_note_settings', array() );
$cn = array_merge( array( 'enabled' => 'yes', 'email_type' => 'html' ), $cn, array( 'subject' => 'Wiadomość od PB Fish – zamówienie nr {order_number}', 'heading' => 'Wiadomość od PB Fish' ) );
update_option( 'woocommerce_customer_note_settings', $cn );
update_option( 'woocommerce_thumbnail_cropping', 'uncropped' );
update_option( 'woocommerce_catalog_columns', 4 );
update_option( 'woocommerce_catalog_rows', 6 );

// ---------- 6. Zdjęcia banerów ----------
WP_CLI::log( '== Zdjęcia banerów' );
$ids = get_option( 'pbfish_banner_ids', array() );
foreach ( $BANERY as $key => list( $url, $file, $alt ) ) {
	if ( ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ) continue;
	$tmp = download_url( $url, 120 );
	if ( is_wp_error( $tmp ) ) { WP_CLI::warning( "nie pobrano $file: " . $tmp->get_error_message() ); continue; }
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $alt );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); WP_CLI::warning( "błąd $file: " . $id->get_error_message() ); continue; }
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$ids[ $key ] = $id;
	pb( "pobrano $file (#$id)" );
}
update_option( 'pbfish_banner_ids', $ids );

// ---------- 6b. Logo i ikona strony (server/setup/brand, źródło: zrodlo-logo.html) ----------
WP_CLI::log( '== Logo' );
$brand = get_option( 'pbfish_brand', array() );
foreach ( array( 'logo' => array( 'pbfish-logo-personal-best.png', 'PB Fish – sklep wędkarski' ), 'ikona' => array( 'pbfish-ikona.png', 'PB Fish' ) ) as $key => list( $file, $alt ) ) {
	$src = '/setup/brand/' . $file;
	$md5 = md5_file( $src );
	if ( ! empty( $brand[ $key ]['id'] ) && get_post( $brand[ $key ]['id'] ) && $brand[ $key ]['md5'] === $md5 && ( $brand[ $key ]['plik'] ?? '' ) === $file ) continue; // nowa nazwa pliku też wymusza wgranie (pamięć przeglądarek)
	if ( ! empty( $brand[ $key ]['id'] ) ) wp_delete_attachment( $brand[ $key ]['id'], true );
	$tmp = wp_tempnam( $file ); copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $alt );
	if ( is_wp_error( $id ) ) { WP_CLI::warning( "błąd $file: " . $id->get_error_message() ); continue; }
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$brand[ $key ] = array( 'id' => $id, 'md5' => $md5, 'plik' => $file );
	pb( "wgrano $file (#$id)" );
}
update_option( 'pbfish_brand', $brand );
if ( ! empty( $brand['ikona']['id'] ) ) update_option( 'site_icon', $brand['ikona']['id'] );
// Favicon: pliki PNG/ICO w katalogu głównym (Google i iPhone nie lubią ikon WebP); znaczniki w <head> - mu-plugin.
foreach ( glob( '/setup/brand/ikony/*' ) as $f ) copy( $f, ABSPATH . basename( $f ) );
copy( '/setup/brand/pbfish-logo-personal-best.png', ABSPATH . 'pbfish-logo-email-2.png' ); // logo w mailach (PNG; nowa nazwa pliku po zmianie podpisu na PERSONAL BEST – stare kopie w pamięci skrzynek)
pb( 'favicon: favicon.ico + PNG 32/48/180/192/512 w katalogu głównym' );

// ---------- 7. Strony ----------
WP_CLI::log( '== Strony' );
// Kafelki kategorii na stronie głównej: stała kolejność, 6 sztuk (równe rzędy: 6 / 3+3 / 3+3)
$kafelki = array();
foreach ( array( 'wedki-podlodowe', 'balansowki', 'blachy-podlodowe', 'przynety-vib', 'kolowrotki-podlodowe', 'akcesoria-wedkarskie' ) as $ks ) { $kt = get_term_by( 'slug', $ks, 'product_cat' ); if ( $kt ) $kafelki[] = $kt->term_id; }
$vars = $C + $ids + array( 'KAT_PODLODOWE' => $podlodowe ? $podlodowe->term_id : '', 'KAT_KAFELKI' => implode( ',', $kafelki ) );
$pages = array(
	'strona-glowna'       => array( 'Strona główna', 'page-blank.php' ),
	'regulamin'           => array( 'Regulamin', '' ),
	'polityka-prywatnosci'=> array( 'Polityka prywatności', '' ),
	'zwroty-i-reklamacje' => array( 'Zwroty i reklamacje', '' ),
	'dostawa-i-platnosci' => array( 'Dostawa i płatności', '' ),
	'kontakt'             => array( 'Kontakt', '' ),
	'o-nas'               => array( 'O nas', '' ), // 2026-12-08 (Merchant Center: informacje o sprzedawcy)
);
$page_ids = array();
foreach ( $pages as $slug => list( $title, $tpl ) ) {
	$content = pb_fill( file_get_contents( "/setup/pages/$slug.html" ), $vars );
	$existing = get_page_by_path( $slug );
	$data = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'comment_status' => 'closed' );
	if ( $existing ) { $data['ID'] = $existing->ID; $id = wp_update_post( $data ); } else { $id = wp_insert_post( $data ); }
	update_post_meta( $id, '_wp_page_template', $tpl ? $tpl : 'default' );
	$page_ids[ $slug ] = $id;
	pb( "$title (#$id)" );
}
// stara strona "Polityka prywatności" z WordPressa (szkic) - usuwamy, żeby nie było dwóch
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'private' ), 'numberposts' => -1, 'title' => 'Polityka prywatności' ) ) as $p ) {
	if ( $p->ID != $page_ids['polityka-prywatnosci'] ) wp_delete_post( $p->ID, true );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $page_ids['strona-glowna'] );
update_option( 'wp_page_for_privacy_policy', $page_ids['polityka-prywatnosci'] );
update_option( 'woocommerce_terms_page_id', $page_ids['regulamin'] );
update_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text', 'Przeczytałem/am i akceptuję [terms]' );
update_option( 'woocommerce_checkout_privacy_policy_text', 'Twoje dane osobowe przetwarzamy w celu realizacji zamówienia. Szczegóły: [privacy_policy].' );
update_option( 'woocommerce_registration_privacy_policy_text', 'Twoje dane osobowe przetwarzamy w celu prowadzenia konta. Szczegóły: [privacy_policy].' );

// ---------- 8. Menu ----------
WP_CLI::log( '== Menu' );
function pb_menu( $name, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	$mid  = $menu ? $menu->term_id : wp_create_nav_menu( $name );
	foreach ( wp_get_nav_menu_items( $mid ) ?: array() as $it ) wp_delete_post( $it->ID, true );
	$pos = 1;
	foreach ( $items as $it ) {
		$args = array( 'menu-item-status' => 'publish', 'menu-item-position' => $pos++ );
		if ( $it[0] === 'cat' ) { $t = pb_cat( $it[1] ); if ( ! $t ) continue; $args += array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $t->term_id, 'menu-item-title' => ( $it[2] ?? null ) ?: $t->name ); }
		else { $args += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $it[1] ); }
		$item_id = wp_update_nav_menu_item( $mid, 0, $args );
		// podmenu: array( 'cat', slug, tytuł, array( dzieci ) ) - dziecko pomijane, gdy kategoria pusta
		foreach ( $it[3] ?? array() as $ch ) {
			$ct = pb_cat( $ch[1] ); if ( ! $ct || ! $ct->count ) continue;
			wp_update_nav_menu_item( $mid, 0, array( 'menu-item-status' => 'publish', 'menu-item-position' => $pos++, 'menu-item-parent-id' => $item_id,
				'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $ct->term_id, 'menu-item-title' => $ch[2] ?? $ct->name ) );
		}
	}
	return $mid;
}
$m_kat = pb_menu( 'Kategorie', array(
	array( 'cat', 'wedki-podlodowe' ), // bez podmenu marek (decyzja 2026-12-01) - marka w filtrach

	array( 'cat', 'balansowki' ), array( 'cat', 'blachy-podlodowe' ), array( 'cat', 'przynety-vib', 'Cykady VIB' ),
	array( 'cat', 'kolowrotki-podlodowe' ),
	// Zestawy zdjęte z menu 2026-12-22 (brak sprzedaży; kategoria i karty zostają): array( 'cat', 'zestawy-podlodowe', 'Zestawy' ),
	array( 'cat', 'akcesoria-wedkarskie', null, array( array( 'cat', 'pudelka-wedkarskie' ), array( 'cat', 'noze-do-swidrow' ), array( 'cat', 'torby-wedkarskie' ), array( 'cat', 'rekawice-wedkarskie' ) ) ), // podmenu (2026-12-07; rękawice 2026-12-10)
) );
if ( wp_count_posts()->publish && ( $pp = get_page_by_path( 'poradnik' ) ) ) { // Poradnik w menu, gdy są artykuły
	wp_update_nav_menu_item( $m_kat, 0, array( 'menu-item-status' => 'publish', 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $pp->ID, 'menu-item-title' => 'Poradnik' ) );
}
$m_info = pb_menu( 'Informacje', array(
	array( 'page', $page_ids['dostawa-i-platnosci'] ), array( 'page', $page_ids['zwroty-i-reklamacje'] ),
	array( 'page', $page_ids['regulamin'] ), array( 'page', $page_ids['polityka-prywatnosci'] ), array( 'page', $page_ids['o-nas'] ), array( 'page', $page_ids['kontakt'] ),
) );
$loc = get_theme_mod( 'nav_menu_locations', array() );
$loc['primary'] = $m_kat; $loc['primary_mobile'] = $m_kat; $loc['footer'] = 0; // linki są w kolumnie Informacje
set_theme_mod( 'nav_menu_locations', $loc );
pb( 'menu Kategorie (nagłówek) i Informacje (stopka)' );

// ---------- 9. Nagłówek, stopka, sklep (Flatsome) ----------
WP_CLI::log( '== Wygląd Flatsome' );
$mods = array(
	'site_logo'                     => isset( $brand['logo']['id'] ) ? $brand['logo']['id'] : '',
	'logo_width'                    => 280,
	'header_height'                 => 90,
	'topbar_show'                   => 1,
	'topbar_bg'                     => '#08384d',
	'topbar_elements_left'          => array( 'html' ),
	'topbar_elements_center'        => array(),
	'topbar_elements_right'         => array( 'html-2' ),
	// Belka: ceny dostaw (nie powtarza paska zalet pod banerem) + telefon
	'topbar_left'                   => '<span class="pb-top">Darmowa dostawa od <b>199 zł</b><i>·</i>Paczkomat <b>15 zł</b><i>·</i>Kurier <b>17 zł</b></span>',
	'topbar_right'                  => '<span class="pb-top">Pomoc: <a href="tel:' . $C['TEL_LINK'] . '">' . $C['TEL'] . '</a> <span class="pb-hide-sm">(pon.–pt. ' . $C['GODZINY'] . ')</span></span>',
	'header_elements_left'          => array( 'search-form' ),
	'header_elements_right'         => array( 'account', 'divider', 'cart' ),
	'header_elements_bottom_left'   => array( 'nav' ),
	'header_elements_bottom_center' => array(),
	'header_elements_bottom_right'  => array(),
	'header_bottom_height'          => 50,
	'nav_position_bg'               => '#0b4f6c',
	'nav_position_color'            => 'dark',
	'nav_uppercase_bottom'          => 1,
	'search_placeholder'            => 'Szukaj: balansówka, blaszka, wędka…',
	'search_by_sku'                 => 1, // podpowiedzi wyszukiwarki także po kodzie produktu (SKU)
	'footer_1'                      => 1,
	'footer_1_columns'              => '4',
	'footer_1_color'                => 'dark',
	'footer_1_bg_color'             => '#0b2f40',
	'footer_2'                      => 0,
	'footer_bottom_color'           => '#08242f',
	'footer_left_text'              => '© [ux_current_year] ' . $C['SKLEP'],
	// Własne oznaczenia płatności zamiast przykładowych ikon Flatsome (Stripe/PayPal - nie mamy)
	'footer_right_text'             => '<ul class="pb-pay" aria-label="Metody płatności i dostawy">' . ( $p24 ? '<li>BLIK</li><li>Przelewy24</li><li>Karta</li>' : '' ) . '<li>Przelew</li><li>Pobranie</li><li>InPost</li></ul>',
	'blog_single_footer_meta'       => 0, // bez stopki „Ten wpis został opublikowany w… Dodaj do zakładek” (2026-12-10)
	'payment_icons_placement'       => array(), // bez ikon Visa/PayPal/Stripe szablonu – nie obsługujemy tych płatności (Merchant Center, 2026-12-08)
	'payment_icons'                 => array(),
	'category_sidebar'              => 'left-sidebar',
	'products_pr_page'              => 24,
	'category_row_count'            => 3,
	'equalize_product_box'          => 1,
	// Po najechaniu: bez drugiego zdjęcia z galerii (nakładało się na pierwsze) i bez paska „Szybki podgląd”;
	// zostaje lekkie powiększenie zdjęcia (mu-plugin).
	'product_hover'                 => 'none',
	'disable_quick_view'            => 1,
	// Typografia: Inter (bardzo czytelny krój interfejsowy, pełne polskie znaki) zamiast domyślnego Lato;
	// ciemniejszy tekst zamiast domyślnej szarości Flatsome (#777) - lepszy kontrast (WCAG AA).
	'type_texts'                    => array( 'font-family' => 'Inter', 'variant' => 'regular' ),
	'type_headings'                 => array( 'font-family' => 'Inter', 'variant' => '700' ),
	'type_nav'                      => array( 'font-family' => 'Inter', 'variant' => '600' ),
	'type_alt'                      => array( 'font-family' => 'Inter', 'variant' => 'regular' ),
	'google_fonts_cdn'              => 0,       // czcionki z własnego serwera, nie z Google (RODO)
	'color_texts'                   => '#2b3a42',
	'type_headings_color'           => '#13303d',
	'color_links'                   => '#0b4f6c',
	'color_links_hover'             => '#e07a1f',
	'color_widget_links'            => '#2b3a42',
	'color_widget_links_hover'      => '#0b4f6c',
	'text_transform_breadcrumbs'    => 'none',
	// Strona produktu
	'product_layout'                => 'no-sidebar', // bez pustego paska bocznego: zdjęcie | informacje
	'product_image_width'           => 6,
	'product_next_prev_nav'         => 0,
	'product_title_divider'         => 0,
	'product_info_meta'             => 0,       // kod produktu wyświetla mu-plugin, kategoria jest w okruszkach
	'product_info_share'            => 1,
	'social_icons'                  => array( 'facebook' ),
	// ikony „obserwuj” (menu boczne na telefonie): tylko Facebook PB Fish; puste = ikona ukryta (były wzorcowe http://url)
	'follow_facebook'               => 'https://www.facebook.com/pbfishpl',
	'follow_instagram'              => '',
	'follow_twitter'                => '',
	'follow_email'                  => '',
	'product_sticky_cart'           => 1,
	// Podobne produkty: siatka 4 produktów (bez karuzeli - strzałki nachodziły na produkty), na telefonie 2 w rzędzie
	'related_products'              => 'grid',
	'related_products_pr_row'       => 4,
	'related_products_pr_row_tablet'=> 4,
	'related_products_pr_row_mobile'=> 2,
	'max_related_products'          => 4,       // przyklejony przycisk koszyka przy przewijaniu
	'color_primary'                 => '#0b4f6c',
	'color_secondary'               => '#e07a1f',
);
foreach ( $mods as $k => $v ) set_theme_mod( $k, $v );
// Kalkulator rat Przelewy24 (karta produktu, zamówienie) - razem z przełącznikiem P24
foreach ( array( 'p24_installments_enabled', 'p24_installments_show_widget_on_product', 'p24_installments_show_widget_on_checkout', 'p24_installments_show_as_payment_method', 'p24_installments_show_simulator' ) as $opt ) {
	if ( get_option( $opt, null ) !== null ) update_option( $opt, 'no' ); // kalkulator rat wtyczki woo-przelewy24 – wyłączony
}
foreach ( array( 'woocommerce_p24-online-payments_settings', 'woocommerce_p24-card_settings', 'woocommerce_p24-blik_settings', 'woocommerce_p24-google-pay_settings', 'woocommerce_p24-apple-pay_settings' ) as $opt ) {
	$g = get_option( $opt );
	if ( ! is_array( $g ) ) continue;
	$g['enabled'] = 'no';
	if ( 'woocommerce_p24-online-payments_settings' === $opt && $p24_wlasne ) { // jedna pozycja w kasie, wybór BLIK/przelew/karta na stronie P24 (jak dotąd przy Dotpay)
		$g['enabled']                = 'yes';
		$g['title']                  = 'Przelewy24 – BLIK, szybki przelew, karta';
		$g['description']            = 'Po złożeniu zamówienia przejdziesz do Przelewy24 i zapłacisz BLIK-iem, szybkim przelewem lub kartą. Wysyłamy od razu po opłaceniu.';
		$g['show_available_methods'] = 'no';
		$g['feature_as_gateway']     = 'no';
		$g['fee_enabled']            = 'no';
	}
	update_option( $opt, $g );
}
pb( 'Przelewy24 (własne konto ' . get_option( 'p24_merchant_id' ) . '): ' . ( $p24_wlasne ? 'włączona' : 'wyłączona' ) );
// Przelewy24 przez interfejs Dotpay (mu-plugins/pbfish-p24.php) – włączana przełącznikiem P24, tylko gdy w panelu jest ID i PIN
$g = get_option( 'woocommerce_pbfish_p24_settings' );
if ( is_array( $g ) ) {
	$ma_dane = '' !== trim( (string) ( $g['dp_id'] ?? '' ) ) && '' !== trim( (string) ( $g['dp_pin'] ?? '' ) );
	$g['enabled'] = ( $p24 && $ma_dane && ! $p24_wlasne ) ? 'yes' : 'no'; // przy własnym koncie P24 Dotpay wyłączony
	update_option( 'woocommerce_pbfish_p24_settings', $g );
	pb( 'Przelewy24 (Dotpay): ' . ( 'yes' === $g['enabled'] ? 'włączona' : 'wyłączona' ) );
}
pb( 'ustawiono ' . count( $mods ) . ' opcji' );

// ---------- 10. Widżety stopki ----------
WP_CLI::log( '== Stopka' );
$html = array(
	array( 'PB Fish', '<p>Sklep z przynętami i sprzętem do wędkarstwa podlodowego: balansówki, blaszki, cykady VIB, wędki i kołowrotki.</p><p>Wysyłka w ' . $C['CZAS_WYSYLKI'] . ' w dni robocze.</p>' . ( taxonomy_exists( 'product_brand' ) && get_term_by( 'slug', 'iron-wolf', 'product_brand' ) ? '<p>Marki: <a href="/marka/iron-wolf/">Iron Wolf</a> · <a href="/marka/larus/">Larus</a> · <a href="/marka/lucky-john/">Lucky John</a> · <a href="/marka/norfin/">Norfin</a></p>' : '' ) ),
	array( 'Informacje', '<ul class="pb-links"><li><a href="/dostawa-i-platnosci/">Dostawa i płatności</a></li><li><a href="/zwroty-i-reklamacje/">Zwroty i reklamacje</a></li><li><a href="/o-nas/">O nas</a></li><li><a href="/regulamin/">Regulamin</a></li><li><a href="/polityka-prywatnosci/">Polityka prywatności</a></li><li><a href="/kontakt/">Kontakt</a></li>' . ( wp_count_posts()->publish ? '<li><a href="/poradnik/">Poradnik</a></li>' : '' ) . '</ul>' ),
	array( 'Kontakt', '<ul class="pb-links"><li><a href="tel:' . $C['TEL_LINK'] . '">' . $C['TEL'] . '</a></li><li><a href="mailto:' . $C['EMAIL'] . '">' . $C['EMAIL'] . '</a></li><li class="pb-muted">pon.–pt. ' . $C['GODZINY'] . '</li></ul>' ),
	array( 'Dane firmy', '<p>' . $C['FIRMA'] . '<br>' . $C['ADRES_SIEDZIBY'] . '<br>NIP ' . $C['NIP'] . ' · REGON ' . $C['REGON'] . '</p><p><span class="pb-muted">Adres do zwrotów:</span><br>' . $C['ADRES_KORESPONDENCJI'] . '</p>' ),
);
$widgets = array( '_multiwidget' => 1 );
$ids_w   = array();
foreach ( $html as $i => list( $title, $content ) ) {
	$widgets[ $i + 1 ] = array( 'title' => $title, 'content' => $content );
	$ids_w[] = 'custom_html-' . ( $i + 1 );
}
update_option( 'widget_custom_html', $widgets );
$sb = get_option( 'sidebars_widgets', array() );
$sb['sidebar-footer-1'] = $ids_w;
$sb['sidebar-footer-2'] = array();
// panel boczny strony/bloga - pusty (sklep ma własny panel z filtrami)
$sb['sidebar-main'] = array();
// Bez filtrów Kolor (kolor widać na zdjęciach, 2026-12-01) i Model (2026-12-03); Marka pierwsza
$lnav = get_option( 'widget_woocommerce_layered_nav', array() );
if ( ! empty( $sb['shop-sidebar'] ) ) {
	$sb['shop-sidebar'] = array_values( array_filter( $sb['shop-sidebar'], function ( $w ) use ( $lnav ) {
		// bez filtra Kolor i Model (każdy model to 1 produkt - filtr nic nie zawęża, decyzja 2026-12-03)
		if ( preg_match( '/^woocommerce_layered_nav-(\d+)$/', $w, $m ) && in_array( $lnav[ $m[1] ]['attribute'] ?? '', array( 'kolor', 'model' ), true ) ) return false;
		return true;
	} ) );
	// Marka na samej górze panelu filtrów
	usort( $sb['shop-sidebar'], function ( $a, $b ) use ( $lnav ) {
		$ma = preg_match( '/^woocommerce_layered_nav-(\d+)$/', $a, $x ) && ( $lnav[ $x[1] ]['attribute'] ?? '' ) === 'marka';
		$mb = preg_match( '/^woocommerce_layered_nav-(\d+)$/', $b, $y ) && ( $lnav[ $y[1] ]['attribute'] ?? '' ) === 'marka';
		return (int) $mb - (int) $ma;
	} );
}
if ( ! empty( $sb['shop-sidebar'] ) ) {
	$sb['shop-sidebar'] = array_values( array_filter( $sb['shop-sidebar'], function ( $w ) { return strpos( $w, 'woocommerce_product_categories' ) !== 0; } ) );
}
update_option( 'sidebars_widgets', $sb );
pb( 'stopka: 4 kolumny' );

// ---------- 11. Porządki ----------
WP_CLI::log( '== Porządki' );
foreach ( array( 'hello-world', 'sample-page', 'przykladowa-strona' ) as $slug ) {
	$p = get_page_by_path( $slug, OBJECT, array( 'post', 'page' ) );
	if ( $p ) { wp_delete_post( $p->ID, true ); pb( "usunięto $slug" ); }
}
// puste wartości atrybutów (np. po zmianie nazw)
foreach ( wc_get_attribute_taxonomy_names() as $tx ) {
	foreach ( get_terms( array( 'taxonomy' => $tx, 'hide_empty' => false ) ) as $t ) {
		// count liczy tylko opublikowane - nie usuwamy wartości użytych w szkicach (np. nowe produkty przed publikacją)
		if ( (int) $t->count === 0 && ! get_objects_in_term( $t->term_id, $tx ) ) { wp_delete_term( $t->term_id, $tx ); pb( "usunięto pustą wartość $tx: {$t->name}" ); }
	}
}
flush_rewrite_rules( false );
wc_delete_product_transients();
WP_CLI::success( 'Wygląd i treści zaktualizowane.' );
