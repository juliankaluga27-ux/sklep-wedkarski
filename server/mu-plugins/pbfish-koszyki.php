<?php
/**
 * Plugin Name: PB Fish – porzucone koszyki
 * Description: Zapis koszyka, gdy klient poda e-mail w kasie (albo jest zalogowany). Mail 1 po 1 h bez zamówienia,
 *              mail 2 po 5 dniach z jednorazowym kodem -10% (tylko dla tego e-maila, ważny 7 dni, bez zestawów).
 *              Link „nie wysyłaj więcej”. Wysyłka: WP-cron co 5 min (crontab: curl https://pbfish.pl/wp-cron.php).
 *              Panel: WooCommerce → Porzucone koszyki (komu, kiedy, co było w koszyku). Wzór: june.pl (june-koszyki.php).
 *              Decyzja właściciela 2026-12-21: bez osobnej zgody w kasie (jak june.pl), z linkiem wypisania.
 */
defined( 'ABSPATH' ) || exit;

const PBFISH_KOSZ_MAIL1      = HOUR_IN_SECONDS;      // po ostatniej zmianie koszyka
const PBFISH_KOSZ_MAIL2      = 5 * DAY_IN_SECONDS;   // po mailu 1
const PBFISH_KOSZ_KUPON_DNI  = 7;
const PBFISH_KOSZ_RABAT      = 10;

function pbfish_kosz_tabela() { global $wpdb; return $wpdb->prefix . 'pbfish_koszyki'; }

add_action( 'init', function () {
	if ( get_option( 'pbfish_koszyki_db' ) === '1' ) return;
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . pbfish_kosz_tabela() . " (
		id bigint unsigned NOT NULL AUTO_INCREMENT,
		token varchar(40) NOT NULL,
		email varchar(190) NOT NULL,
		imie varchar(100) NOT NULL DEFAULT '',
		koszyk longtext NOT NULL,
		suma decimal(10,2) NOT NULL DEFAULT 0,
		utworzony datetime NOT NULL,
		zmieniony datetime NOT NULL,
		etap tinyint NOT NULL DEFAULT 0,
		mail1 datetime NULL,
		mail2 datetime NULL,
		kupon varchar(40) NOT NULL DEFAULT '',
		status varchar(20) NOT NULL DEFAULT 'aktywny',
		uwagi varchar(190) NOT NULL DEFAULT '',
		zamowienie bigint unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY token (token),
		KEY email (email),
		KEY status (status)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'pbfish_koszyki_db', '1', true );
} );

function pbfish_kosz_wypisany( $email ) {
	return in_array( strtolower( $email ), (array) get_option( 'pbfish_koszyki_wypisani', array() ), true );
}

/** Czy produkt jest zestawem (zestawy bez rabatu – jak SWIETA10). */
function pbfish_kosz_zestaw( $product_id ) {
	if ( get_post_meta( $product_id, '_pb_zestaw', true ) ) return true;
	return has_term( 'zestawy-podlodowe', 'product_cat', $product_id );
}

function pbfish_kosz_zawartosc() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) return array();
	$out = array();
	foreach ( WC()->cart->get_cart() as $it ) {
		$out[] = array( 'p' => (int) $it['product_id'], 'v' => (int) $it['variation_id'], 'q' => (int) $it['quantity'],
			'a' => isset( $it['variation'] ) ? (array) $it['variation'] : array() );
	}
	return $out;
}

function pbfish_kosz_zapisz( $email = '', $imie = '' ) {
	if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) return;
	global $wpdb; $t = pbfish_kosz_tabela();
	$token = (string) WC()->session->get( 'pbfish_kosz' );
	$row   = $token ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE token=%s", $token ) ) : null;
	if ( $row && $row->status !== 'aktywny' ) { $row = null; $token = ''; }   // po zamówieniu / mailu 2 – nowy koszyk = nowy wiersz
	if ( ! $email && $row ) $email = $row->email;
	if ( ! $email && is_user_logged_in() ) $email = wp_get_current_user()->user_email;
	$email = strtolower( trim( (string) $email ) );
	if ( ! is_email( $email ) ) return;
	$k     = pbfish_kosz_zawartosc();
	$teraz = current_time( 'mysql' );
	if ( ! $k ) {
		if ( $row ) $wpdb->update( $t, array( 'status' => 'pusty', 'zmieniony' => $teraz ), array( 'id' => $row->id ) );
		return;
	}
	$json = wp_json_encode( $k );
	$suma = (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax();
	if ( $row ) {
		$d = array( 'email' => $email, 'suma' => $suma );
		if ( $imie ) $d['imie'] = $imie;
		if ( $json !== $row->koszyk ) { $d['koszyk'] = $json; $d['zmieniony'] = $teraz; }
		$wpdb->update( $t, $d, array( 'id' => $row->id ) );
	} else {
		$token = wp_generate_password( 32, false );
		$wpdb->insert( $t, array( 'token' => $token, 'email' => $email, 'imie' => $imie, 'koszyk' => $json, 'suma' => $suma,
			'utworzony' => $teraz, 'zmieniony' => $teraz ) );
		WC()->session->set( 'pbfish_kosz', $token );
	}
}

// Kasa (bloki): e-mail przychodzi ze Store API przy wpisywaniu danych.
add_action( 'woocommerce_store_api_cart_update_customer_from_request', function ( $customer ) {
	pbfish_kosz_zapisz( $customer->get_billing_email(), $customer->get_billing_first_name() );
}, 20 );
add_action( 'woocommerce_cart_updated', function () {
	if ( ! WC()->session ) return;
	if ( WC()->session->get( 'pbfish_kosz' ) || is_user_logged_in() ) pbfish_kosz_zapisz();
}, 20 );

/** Zamówienie złożone → koniec przypomnień (po tokenie z sesji i po e-mailu). */
function pbfish_kosz_zamowienie( $order ) {
	if ( is_numeric( $order ) ) $order = wc_get_order( $order );
	if ( ! $order ) return;
	global $wpdb; $t = pbfish_kosz_tabela();
	$token  = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( 'pbfish_kosz' ) : '';
	$email  = strtolower( $order->get_billing_email() );
	$kupony = array_map( 'strtoupper', $order->get_coupon_codes() );
	// także wiersze po mailu 2 (status „wyslany”) – zakup z kodem albo w ciągu ważności kodu = odzyskany
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status IN ('aktywny','wyslany') AND (token=%s OR email=%s)", $token, $email ) );
	foreach ( $rows as $r ) {
		if ( $r->status === 'wyslany' && $r->mail2 && strtotime( $r->mail2 ) < current_time( 'timestamp' ) - PBFISH_KOSZ_KUPON_DNI * DAY_IN_SECONDS ) continue;
		$odz = $r->etap > 0 || ( $r->kupon && in_array( strtoupper( $r->kupon ), $kupony, true ) );
		$wpdb->update( $t, array( 'status' => $odz ? 'odzyskany' : 'zamowienie', 'zamowienie' => $order->get_id() ), array( 'id' => $r->id ) );
	}
	if ( WC()->session ) WC()->session->set( 'pbfish_kosz', null );
}
add_action( 'woocommerce_store_api_checkout_order_processed', 'pbfish_kosz_zamowienie', 20 );
add_action( 'woocommerce_checkout_order_processed', 'pbfish_kosz_zamowienie', 20 );
// Zamówienia ręczne / z innego urządzenia łapie cron (pbfish_kosz_ma_zamowienie po e-mailu). NIE woocommerce_new_order –
// kasa blokowa tworzy szkic zamówienia już przy wejściu do kasy.

function pbfish_kosz_ma_zamowienie( $email, $od ) {
	$ids = wc_get_orders( array( 'billing_email' => $email, 'limit' => 1, 'return' => 'ids', 'type' => 'shop_order',
		'date_created' => '>=' . strtotime( get_gmt_from_date( $od ) . ' UTC' ),
		'status' => array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed' ) ) );
	return $ids ? (int) $ids[0] : 0;
}

/** Krótka nazwa (do „ – ”). */
function pbfish_kosz_nazwa( $p ) {
	$par = $p->is_type( 'variation' ) ? wc_get_product( $p->get_parent_id() ) : $p;
	$n   = preg_split( '/\s+[–-]\s+/u', $par ? $par->get_name() : $p->get_name() )[0];
	if ( $p->is_type( 'variation' ) ) {
		$roz = wc_get_formatted_variation( $p, true, false, false );
		if ( $roz ) $n .= ', ' . $roz;
	}
	return $n;
}

/* ---------- Maile ---------- */

function pbfish_kosz_produkty_html( $row, &$z_rabatem = null ) {
	$h = ''; $dost = 0; $z_rabatem = 0;
	foreach ( (array) json_decode( $row->koszyk, true ) as $it ) {
		$p = wc_get_product( $it['v'] ?: $it['p'] );
		if ( ! $p || ! $p->is_purchasable() || ! $p->is_in_stock() ) continue;
		$dost++;
		if ( ! pbfish_kosz_zestaw( $it['p'] ) ) $z_rabatem++;
		$par = $it['v'] ? wc_get_product( $it['p'] ) : $p;
		$img = wp_get_attachment_image_url( $p->get_image_id() ?: $par->get_image_id(), 'woocommerce_thumbnail' );
		$h  .= '<tr><td style="padding:10px 12px 10px 0;width:90px;vertical-align:top;border-bottom:1px solid #e3eaee">'
			. ( $img ? '<a href="' . esc_url( $par->get_permalink() ) . '"><img src="' . esc_url( $img ) . '" width="80" alt="" style="width:80px;height:auto;border-radius:6px;display:block"></a>' : '' )
			. '</td><td style="padding:10px 0;vertical-align:top;border-bottom:1px solid #e3eaee;font-size:15px;line-height:1.4">'
			. '<a href="' . esc_url( $par->get_permalink() ) . '" style="color:#0b4f6c;text-decoration:none;font-weight:600">' . esc_html( pbfish_kosz_nazwa( $p ) ) . '</a>'
			. ( $it['q'] > 1 ? '<br><span style="color:#555">Ilość: ' . (int) $it['q'] . '</span>' : '' )
			. '<br><strong>' . wc_price( wc_get_price_including_tax( $p ) ) . '</strong></td></tr>';
	}
	return $dost ? '<table cellspacing="0" cellpadding="0" border="0" style="width:100%;margin:16px 0 22px">' . $h . '</table>' : '';
}

function pbfish_kosz_przycisk( $url, $tekst ) {
	return '<p style="text-align:center;margin:26px 0"><a href="' . esc_url( $url ) . '" style="background:#e07a1f;color:#fff;text-decoration:none;'
		. 'padding:14px 30px;border-radius:6px;font-weight:600;font-size:16px;display:inline-block">' . esc_html( $tekst ) . '</a></p>';
}

/** Kod rabatowy: -10%, jednorazowy, tylko dla e-maila, bez zestawów. */
function pbfish_kosz_kupon( $row ) {
	$kod = 'PBFISH-' . strtoupper( wp_generate_password( 6, false ) );
	$kat = get_term_by( 'slug', 'zestawy-podlodowe', 'product_cat' );
	global $wpdb;
	$zestawy = array_map( 'intval', $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_pb_zestaw' AND meta_value<>''" ) );
	$c = new WC_Coupon();
	$c->set_code( $kod );
	$c->set_discount_type( 'percent' );
	$c->set_amount( PBFISH_KOSZ_RABAT );
	$c->set_individual_use( true );
	$c->set_usage_limit( 1 );
	$c->set_usage_limit_per_user( 1 );
	$c->set_email_restrictions( array( $row->email ) );
	$c->set_excluded_product_categories( $kat ? array( (int) $kat->term_id ) : array() );
	$c->set_excluded_product_ids( $zestawy );
	$c->set_date_expires( time() + PBFISH_KOSZ_KUPON_DNI * DAY_IN_SECONDS );
	$c->set_description( 'Porzucony koszyk #' . $row->id . ' (automatycznie)' );
	$c->save();
	return $kod;
}

function pbfish_kosz_wyslij( $row, $nr ) {
	$produkty = pbfish_kosz_produkty_html( $row, $z_rabatem );
	if ( ! $produkty ) return 'brak dostępnych produktów';
	if ( $nr === 2 && ! $z_rabatem ) return 'w koszyku same zestawy (bez rabatu)';
	$hej    = $row->imie ? 'Dzień dobry ' . esc_html( $row->imie ) . ',' : 'Dzień dobry,';
	$link   = add_query_arg( array( 'pbfish_koszyk' => $row->token ), home_url( '/' ) );
	$wypisz = add_query_arg( array( 'pbfish_koszyk_wypisz' => $row->token ), home_url( '/' ) );
	$kod    = '';
	if ( $nr === 1 ) {
		$temat    = 'Twój koszyk w PB Fish czeka';
		$naglowek = 'Coś zostało w koszyku';
		$tresc    = '<p>' . $hej . '</p><p>zamówienie nie zostało dokończone – wybrane produkty odłożyliśmy. '
			. 'Jedno kliknięcie i wracasz do koszyka.</p>' . $produkty . pbfish_kosz_przycisk( $link, 'Wróć do koszyka' )
			. '<p>Pytanie o wędkę, przynętę albo dostawę? Odpisz na tego maila albo zadzwoń: +48 797 878 356.</p>';
	} else {
		$kod      = pbfish_kosz_kupon( $row );
		$do       = wp_date( 'j.m.Y', time() + PBFISH_KOSZ_KUPON_DNI * DAY_IN_SECONDS );
		$link     = add_query_arg( array( 'pbfish_koszyk' => $row->token, 'kod' => $kod ), home_url( '/' ) );
		$temat    = '-' . PBFISH_KOSZ_RABAT . '% na produkty z Twojego koszyka w PB Fish';
		$naglowek = '-' . PBFISH_KOSZ_RABAT . '% na Twój koszyk';
		$tresc    = '<p>' . $hej . '</p><p>produkty nadal czekają w koszyku. Żeby łatwiej było się zdecydować, mamy dla Ciebie '
			. 'jednorazowy kod rabatowy:</p>'
			. '<div style="border:2px dashed #0b4f6c;border-radius:10px;padding:16px;text-align:center;margin:18px 0">'
			. '<div style="font-size:26px;font-weight:800;letter-spacing:2px;color:#0b4f6c">' . esc_html( $kod ) . '</div>'
			. '<div style="color:#555;font-size:14px;margin-top:4px">-' . PBFISH_KOSZ_RABAT . '% na zamówienie (bez zestawów) · ważny do ' . $do . '</div></div>'
			. $produkty . pbfish_kosz_przycisk( $link, 'Wróć do koszyka z rabatem' )
			. '<p style="font-size:13px;color:#666">Kod jest jednorazowy i działa z adresem e-mail, na który wysłaliśmy tę wiadomość. '
			. 'Po kliknięciu przycisku doda się do koszyka sam.</p>';
	}
	$tresc .= '<p style="font-size:12px;color:#888;margin-top:28px">Nie chcesz dostawać przypomnień o koszyku? '
		. '<a href="' . esc_url( $wypisz ) . '" style="color:#888">Nie wysyłaj więcej</a>.</p>';
	$mailer = WC()->mailer();
	$html   = $mailer->wrap_message( $naglowek, $tresc );
	$e      = new WC_Email();
	$html   = $e->style_inline( $html );
	$ok = $mailer->send( $row->email, $temat, $html, array( 'Content-Type: text/html; charset=UTF-8',
		'List-Unsubscribe: <' . $wypisz . '>' ) );
	return $ok ? array( 'kupon' => $kod ) : 'błąd wysyłki';
}

/* ---------- Cron ---------- */

add_filter( 'cron_schedules', function ( $s ) { $s['pbfish_5min'] = array( 'interval' => 300, 'display' => 'Co 5 minut' ); return $s; } );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'pbfish_koszyki_cron' ) ) wp_schedule_event( time() + 60, 'pbfish_5min', 'pbfish_koszyki_cron' );
} );
add_action( 'pbfish_koszyki_cron', 'pbfish_koszyki_przetworz' );

function pbfish_koszyki_przetworz( $test = false ) {
	global $wpdb; $t = pbfish_kosz_tabela();
	$teraz = current_time( 'timestamp' );
	$log   = array();
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET status='wygasl' WHERE status='aktywny' AND zmieniony < %s",
		wp_date( 'Y-m-d H:i:s', $teraz - 30 * DAY_IN_SECONDS ) ) );
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM $t WHERE status='aktywny' AND ((etap=0 AND zmieniony <= %s) OR (etap=1 AND mail1 <= %s)) ORDER BY id LIMIT 20",
		wp_date( 'Y-m-d H:i:s', $teraz - PBFISH_KOSZ_MAIL1 ), wp_date( 'Y-m-d H:i:s', $teraz - PBFISH_KOSZ_MAIL2 ) ) );
	foreach ( $rows as $r ) {
		$nr = (int) $r->etap + 1;
		if ( pbfish_kosz_wypisany( $r->email ) ) { $wpdb->update( $t, array( 'status' => 'wypisany' ), array( 'id' => $r->id ) ); continue; }
		if ( $zam = pbfish_kosz_ma_zamowienie( $r->email, $r->utworzony ) ) {
			$wpdb->update( $t, array( 'status' => $r->etap ? 'odzyskany' : 'zamowienie', 'zamowienie' => $zam ), array( 'id' => $r->id ) ); continue;
		}
		// bez spamu: mail 1 najwyżej raz na dobę na adres, kod rabatowy najwyżej raz na 30 dni
		$kol   = $nr === 1 ? 'mail1' : 'mail2';
		$okres = $nr === 1 ? DAY_IN_SECONDS : 30 * DAY_IN_SECONDS;
		$byl   = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE email=%s AND id<>%d AND $kol >= %s",
			$r->email, $r->id, wp_date( 'Y-m-d H:i:s', $teraz - $okres ) ) );
		// (2026-12-31) mail 1 nie po mailu z rabatem: dopóki kod z maila 2 (inny koszyk tego adresu) jest ważny, zwykłe przypomnienie nie idzie
		if ( ! $byl && $nr === 1 ) $byl = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE email=%s AND id<>%d AND mail2 >= %s",
			$r->email, $r->id, wp_date( 'Y-m-d H:i:s', $teraz - PBFISH_KOSZ_KUPON_DNI * DAY_IN_SECONDS ) ) );
		if ( $byl ) { $wpdb->update( $t, array( 'status' => 'pominiety', 'uwagi' => "mail $nr: niedawno był już wysłany" ), array( 'id' => $r->id ) ); continue; }
		// i odwrotnie: mail z rabatem czeka, gdy w ostatniej dobie poszło przypomnienie z innego koszyka tego adresu (bez dwóch maili tego samego dnia)
		if ( $nr === 2 && $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE email=%s AND id<>%d AND mail1 >= %s",
			$r->email, $r->id, wp_date( 'Y-m-d H:i:s', $teraz - DAY_IN_SECONDS ) ) ) ) continue;
		if ( $test ) { $log[] = "#{$r->id} mail $nr (test – nie wysłano)"; continue; }
		$w = pbfish_kosz_wyslij( $r, $nr );
		if ( is_array( $w ) ) {
			$d = array( 'etap' => $nr, $kol => current_time( 'mysql' ) );
			if ( $nr === 2 ) { $d['kupon'] = $w['kupon']; $d['status'] = 'wyslany'; }
			$wpdb->update( $t, $d, array( 'id' => $r->id ) );
			$log[] = "#{$r->id} mail $nr wysłany";
		} else {
			$wpdb->update( $t, array( 'status' => 'pominiety', 'uwagi' => "mail $nr: $w" ), array( 'id' => $r->id ) );
			$log[] = "#{$r->id} pominięty: $w";
		}
	}
	return $log;
}

/* ---------- Linki z maili ---------- */

add_action( 'template_redirect', function () {
	if ( empty( $_GET['pbfish_koszyk'] ) && empty( $_GET['pbfish_koszyk_wypisz'] ) ) return;
	global $wpdb; $t = pbfish_kosz_tabela();
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	if ( ! empty( $_GET['pbfish_koszyk_wypisz'] ) ) {
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE token=%s", sanitize_text_field( wp_unslash( $_GET['pbfish_koszyk_wypisz'] ) ) ) );
		if ( $r ) {
			$l   = (array) get_option( 'pbfish_koszyki_wypisani', array() );
			$l[] = strtolower( $r->email );
			update_option( 'pbfish_koszyki_wypisani', array_values( array_unique( $l ) ), false );
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET status='wypisany' WHERE email=%s AND status='aktywny'", $r->email ) );
		}
		wp_die( '<h1 style="font-size:22px">Gotowe</h1><p>Nie będziemy już wysyłać przypomnień o koszyku na ten adres.</p>'
			. '<p><a href="' . esc_url( home_url( '/' ) ) . '">Wróć do PB Fish</a></p>', 'PB Fish', array( 'response' => 200 ) );
	}
	$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE token=%s", sanitize_text_field( wp_unslash( $_GET['pbfish_koszyk'] ) ) ) );
	if ( ! $r || ! function_exists( 'WC' ) ) { wp_safe_redirect( home_url( '/' ) ); exit; }
	if ( WC()->session && ! WC()->session->has_session() ) WC()->session->set_customer_session_cookie( true );
	if ( $r->status !== 'odzyskany' && $r->status !== 'zamowienie' ) {
		WC()->cart->empty_cart();
		foreach ( (array) json_decode( $r->koszyk, true ) as $it ) {
			$p = wc_get_product( $it['v'] ?: $it['p'] );
			if ( $p && $p->is_purchasable() && $p->is_in_stock() ) WC()->cart->add_to_cart( $it['p'], max( 1, $it['q'] ), $it['v'], $it['a'] );
		}
		WC()->session->set( 'pbfish_kosz', $r->token );
		if ( (int) $r->etap > 0 ) $wpdb->update( $t, array( 'uwagi' => 'kliknięty link ' . current_time( 'j.m H:i' ) ), array( 'id' => $r->id ) );
	}
	if ( WC()->customer && ! WC()->customer->get_billing_email() ) { WC()->customer->set_billing_email( $r->email ); WC()->customer->save(); }
	$kod = isset( $_GET['kod'] ) ? wc_format_coupon_code( wp_unslash( $_GET['kod'] ) ) : '';
	if ( $kod && strtoupper( $kod ) === strtoupper( $r->kupon ) && ! WC()->cart->has_discount( $kod ) ) WC()->cart->apply_coupon( $kod );
	wp_safe_redirect( wc_get_cart_url() );
	exit;
}, 1 );

/* ---------- Panel: WooCommerce → Porzucone koszyki ---------- */

function pbfish_kosz_lista_produktow( $json ) {
	$out = array();
	foreach ( (array) json_decode( $json, true ) as $it ) {
		$p = wc_get_product( $it['v'] ?: $it['p'] );
		$n = $p ? pbfish_kosz_nazwa( $p ) : ( '#' . (int) $it['p'] . ' (usunięty)' );
		$sku = $p ? $p->get_sku() : '';
		$out[] = ( $p ? '<a href="' . esc_url( get_edit_post_link( $it['p'] ) ) . '">' . esc_html( $n ) . '</a>' : esc_html( $n ) )
			. ( $sku ? ' <span style="color:#888">' . esc_html( $sku ) . '</span>' : '' ) . ' × ' . (int) $it['q'];
	}
	return implode( '<br>', $out );
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Porzucone koszyki', 'Porzucone koszyki', 'manage_woocommerce', 'pbfish-koszyki', function () {
		global $wpdb; $t = pbfish_kosz_tabela();
		$st  = $wpdb->get_results( "SELECT status, COUNT(*) n, SUM(suma) s FROM $t WHERE utworzony >= NOW() - INTERVAL 30 DAY GROUP BY status", OBJECT_K );
		$n   = function ( $k ) use ( $st ) { return isset( $st[ $k ] ) ? (int) $st[ $k ]->n : 0; };
		$m1  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE mail1 >= NOW() - INTERVAL 30 DAY" );
		$m2  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE mail2 >= NOW() - INTERVAL 30 DAY" );
		$naz = array( 'aktywny' => 'czeka', 'wyslany' => 'wysłany kod, bez zakupu', 'odzyskany' => '✅ odzyskany (kupił po mailu)', 'zamowienie' => 'kupił bez maila',
			'pusty' => 'opróżnił koszyk', 'wypisany' => 'wypisał się', 'pominiety' => 'pominięty', 'wygasl' => 'wygasł (30 dni)' );
		echo '<div class="wrap"><h1>Porzucone koszyki</h1>';
		echo '<p>Koszyk zapisuje się, gdy klient wpisze e-mail w kasie i nie złoży zamówienia. Mail 1 (przypomnienie) po 1 h, mail 2 z kodem -'
			. PBFISH_KOSZ_RABAT . '% (ważny ' . PBFISH_KOSZ_KUPON_DNI . ' dni, bez zestawów) po 5 dniach od maila 1. Złożenie zamówienia zatrzymuje maile.</p>';
		echo '<p><strong>Ostatnie 30 dni:</strong> wysłane maile 1: ' . $m1 . ', maile 2: ' . $m2 . ' · <strong>odzyskane: ' . $n( 'odzyskany' ) . '</strong> ('
			. wc_price( isset( $st['odzyskany'] ) ? $st['odzyskany']->s : 0 ) . ') · kupili bez maila: ' . $n( 'zamowienie' ) . ' · czekają: ' . $n( 'aktywny' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>Koszyk z dnia</th><th>Klient</th><th>Zawartość koszyka</th><th>Wartość</th>'
			. '<th>Mail 1 wysłany</th><th>Mail 2 wysłany / kod</th><th>Status</th><th>Zamówienie</th></tr></thead><tbody>';
		$rows = $wpdb->get_results( "SELECT * FROM $t ORDER BY id DESC LIMIT 200" );
		if ( ! $rows ) echo '<tr><td colspan="8">Na razie brak zapisanych koszyków.</td></tr>';
		foreach ( $rows as $r ) {
			$kod = '';
			if ( $r->kupon ) {
				$c   = new WC_Coupon( $r->kupon );
				$kod = '<br><code>' . esc_html( $r->kupon ) . '</code>' . ( $c->get_id() && $c->get_usage_count() ? ' – użyty' : '' );
			}
			echo '<tr><td>' . esc_html( wp_date( 'j.m.Y H:i', strtotime( get_gmt_from_date( $r->utworzony ) . ' UTC' ) ) ) . '</td>'
				. '<td>' . ( $r->imie ? esc_html( $r->imie ) . '<br>' : '' ) . '<a href="mailto:' . esc_attr( $r->email ) . '">' . esc_html( $r->email ) . '</a></td>'
				. '<td>' . pbfish_kosz_lista_produktow( $r->koszyk ) . '</td>'
				. '<td>' . wc_price( $r->suma ) . '</td>'
				. '<td>' . esc_html( $r->mail1 ? wp_date( 'j.m H:i', strtotime( get_gmt_from_date( $r->mail1 ) . ' UTC' ) ) : '–' ) . '</td>'
				. '<td>' . esc_html( $r->mail2 ? wp_date( 'j.m H:i', strtotime( get_gmt_from_date( $r->mail2 ) . ' UTC' ) ) : '–' ) . $kod . '</td>'
				. '<td>' . esc_html( $naz[ $r->status ] ?? $r->status ) . ( $r->uwagi ? '<br><span style="color:#888">' . esc_html( $r->uwagi ) . '</span>' : '' ) . '</td>'
				. '<td>' . ( $r->zamowienie ? '<a href="' . esc_url( admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $r->zamowienie ) ) . '">#' . (int) $r->zamowienie . '</a>' : '' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	} );
}, 60 );
