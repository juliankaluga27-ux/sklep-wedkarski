<?php
/**
 * Jednorazowo (2026-12-17, decyzja właściciela): prośba o opinię + kod DZIEKUJE10 (−10%, raz na klienta, do 31.01.2027, bez zestawów,
 * tylko dla e-maili tych klientów) do zamówień „Wysłane / zrealizowane” co najmniej 3 dni temu, bez wysłanej prośby.
 * Rabat NIE zależy od opinii (podziękowanie za zakupy). Linki „Oceń” = osobiste linki z pbfish-opinie.php.
 * Uruchomienie: wp eval-file /setup/jednorazowe/prosba-opinie-dziekuje10-2026-12-17.php test   (podgląd 1 maila na sklep@pbfish.pl)
 *               wp eval-file /setup/jednorazowe/prosba-opinie-dziekuje10-2026-12-17.php wyslij (wysyłka do klientów)
 */
defined( 'ABSPATH' ) || exit;
$tryb = $args[0] ?? 'lista';
$gr   = strtotime( '-3 days' );

$zam = array();
foreach ( wc_get_orders( array( 'limit' => -1, 'status' => 'completed', 'type' => 'shop_order' ) ) as $o ) {
	if ( 'pb-test' === $o->get_created_via() || $o->get_meta( '_pb_opinia_wyslana' ) || ! is_email( $o->get_billing_email() ) ) continue;
	if ( strtolower( $o->get_billing_email() ) === strtolower( get_option( 'admin_email' ) ) ) continue; // zamówienia ręczne z e-mailem właściciela
	$d = $o->get_date_completed();
	if ( ! $d || $d->getTimestamp() > $gr ) continue;
	$zam[] = $o;
}
$maile = array_values( array_unique( array_map( fn( $o ) => strtolower( $o->get_billing_email() ), $zam ) ) );

// Kupon DZIEKUJE10
$kod = 'dziekuje10';
$id  = wc_get_coupon_id_by_code( $kod );
$c   = new WC_Coupon( $id ?: 0 );
if ( ! $id ) $c->set_code( $kod );
$kat = get_term_by( 'slug', 'zestawy-podlodowe', 'product_cat' );
$zestawy = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pb_zestaw' ) );
if ( $kat ) $zestawy = array_merge( $zestawy, get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
	'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $kat->term_id ) ) ) ) );
$c->set_description( 'Podziękowanie za zakupy (mail z prośbą o opinię 2026-12-17): -10%, raz na klienta, do 31.01.2027, bez zestawów, tylko e-maile klientów z tej wysyłki. Nie zależy od wystawienia opinii.' );
$c->set_discount_type( 'percent' );
$c->set_amount( 10 );
$c->set_date_expires( ( new DateTime( '2027-01-31 23:59:59', new DateTimeZone( 'Europe/Warsaw' ) ) )->getTimestamp() );
$c->set_individual_use( true );
$c->set_excluded_product_categories( $kat ? array( (int) $kat->term_id ) : array() );
$c->set_excluded_product_ids( array_values( array_unique( array_map( 'intval', $zestawy ) ) ) );
$c->set_usage_limit_per_user( 1 );
$c->set_email_restrictions( array_values( array_unique( array_merge( $maile, array( 'sklep@pbfish.pl' ) ) ) ) );
$c->set_status( 'publish' );
$c->save();
WP_CLI::log( 'Kupon DZIEKUJE10 #' . $c->get_id() . ', e-maili: ' . count( $c->get_email_restrictions() ) . ', zamówień: ' . count( $zam ) . ', adresatów: ' . count( $maile ) );

function pb_d10_mail( $grupa ) {
	$poz = ''; $byly = array(); $o = $grupa[0];
	foreach ( $grupa as $oo ) foreach ( $oo->get_items() as $it ) {
		$pid = (int) $it->get_product_id();
		if ( isset( $byly[ $pid ] ) || ! get_post( $pid ) || pbfish_opinia_juz( $oo->get_id(), $pid ) ) continue;
		$byly[ $pid ] = 1;
		$p   = wc_get_product( $pid );
		$img = $p ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : '';
		$nazwa = preg_split( '/\s+[–-]\s+/u', get_the_title( $pid ), 2 )[0];
		$poz .= '<tr><td style="padding:10px 0;width:76px">' . ( $img ? '<img src="' . esc_url( $img ) . '" width="64" height="64" style="border-radius:6px;object-fit:contain;background:#f3f6f8" alt="">' : '' ) . '</td>'
			. '<td style="padding:10px 12px;font-size:15px;color:#13303d"><b>' . esc_html( $nazwa ) . '</b></td>'
			. '<td style="padding:10px 0;text-align:right"><a href="' . esc_url( pbfish_opinia_link( $oo->get_id(), $pid ) ) . '" style="display:inline-block;background:#e07a1f;color:#fff;text-decoration:none;font-weight:700;padding:10px 16px;border-radius:6px">Oceń ★</a></td></tr>';
	}
	if ( ! $poz ) return '';
	return '<p>Dzień dobry' . ( $o->get_billing_first_name() ? ' ' . esc_html( $o->get_billing_first_name() ) : '' ) . ',</p>'
		. '<p>dziękujemy za ' . ( count( $grupa ) > 1 ? 'zamówienia nr ' . esc_html( implode( ', ', array_map( fn( $x ) => $x->get_order_number(), $grupa ) ) ) : 'zamówienie nr ' . esc_html( $o->get_order_number() ) ) . ' w PB Fish.</p>'
		. '<p>Jeśli masz chwilę, napisz, jak oceniasz sprzęt. Kilka zdań pomoże innym wędkarzom dobrze wybrać, a nam – dobrać ofertę. Liczy się każda szczera opinia, także krytyczna.</p>'
		. '<table style="width:100%;border-collapse:collapse">' . $poz . '</table>'
		. '<div style="margin:18px 0;padding:14px 16px;background:#eef3f6;border-left:4px solid #0b4f6c;border-radius:6px"><b>W podziękowaniu za zakupy</b> mamy dla Ciebie kod <b style="color:#e07a1f;font-size:17px">DZIEKUJE10</b> – −10% na kolejne zamówienie na <a href="https://pbfish.pl/">pbfish.pl</a>, ważny do 31 stycznia 2027 (nie obejmuje zestawów). Kod działa niezależnie od tego, czy wystawisz opinię.</div>'
		. '<p>Połamania kija!<br>Zespół PB Fish</p>'
		. '<p style="color:#6b7c85;font-size:13px">Link do opinii jest osobisty i działa tylko dla produktów z Twojego zamówienia. To jedyna taka wiadomość.</p>';
}

$grupy = array();
foreach ( $zam as $o ) $grupy[ strtolower( $o->get_billing_email() ) ][] = $o;
$m = WC()->mailer();
$temat = 'Dziękujemy za zakupy w PB Fish – mały prezent w środku';
if ( 'test' === $tryb ) {
	foreach ( $grupy as $g ) { $o = $g[0]; $t = pb_d10_mail( $g ); if ( $t ) { $ok = $m->send( 'sklep@pbfish.pl', '[PODGLĄD] ' . $temat, $m->wrap_message( 'Dziękujemy za zakupy', $t ), "Content-Type: text/html\r\n" ); WP_CLI::log( 'Podgląd (zamówienie #' . $o->get_id() . ') → sklep@pbfish.pl: ' . ( $ok ? 'wysłany' : 'BŁĄD' ) ); break; } }
} elseif ( 'wyslij' === $tryb ) {
	$n = 0;
	foreach ( $grupy as $g ) {
		$o = $g[0]; $t = pb_d10_mail( $g );
		if ( ! $t ) { WP_CLI::log( '#' . $o->get_id() . ': brak produktów do oceny – pominięte' ); continue; }
		$ok = $m->send( $o->get_billing_email(), $temat, $m->wrap_message( 'Dziękujemy za zakupy', $t ), "Content-Type: text/html\r\n" );
		if ( $ok ) { foreach ( $g as $oo ) { $oo->update_meta_data( '_pb_opinia_wyslana', current_time( 'mysql' ) ); $oo->add_order_note( 'Wysłano e-mail z prośbą o opinię + kod DZIEKUJE10 (wysyłka 17.12, decyzja właściciela).' ); $oo->save(); } $n++; }
		WP_CLI::log( '#' . implode( ',#', array_map( fn( $x ) => $x->get_id(), $g ) ) . ': ' . ( $ok ? 'wysłany' : 'BŁĄD' ) );
		usleep( 300000 );
	}
	WP_CLI::log( "Wysłano: $n" );
} else {
	foreach ( $grupy as $e => $g ) WP_CLI::log( substr( $e, 0, 3 ) . '… zamówienia #' . implode( ',#', array_map( fn( $x ) => $x->get_id(), $g ) ) . ' ' . $g[0]->get_billing_first_name() );
}
