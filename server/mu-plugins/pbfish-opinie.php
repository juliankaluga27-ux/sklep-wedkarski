<?php
/**
 * Plugin Name: PB Fish – opinie zweryfikowanych kupujących
 * Description: Opinie tylko od kupujących (link z e-maila z podpisem), moderacja w Produkty → Opinie, gwiazdki pod nazwą,
 *              sekcja „Opinie klientów” pod opisem, prośba o opinię e-mailem (zgoda przy zamówieniu lub ręcznie z panelu).
 * Wersja: 2026-12-03
 */
defined( 'ABSPATH' ) || exit;

const PBFISH_OPINIA_DNI = 5; // ile dni po „Wysłane / zrealizowane” wysłać prośbę

// ---------- Ustawienia WooCommerce: oceny gwiazdkowe obowiązkowe, etykieta „zweryfikowany zakup” ----------
add_filter( 'pre_option_woocommerce_enable_reviews', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_enable_review_rating', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_review_rating_required', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_review_rating_verification_label', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_review_rating_verification_required', fn() => 'yes' );

// ---------- Podpisany link do wystawienia opinii (zamówienie + produkt) ----------
function pbfish_opinia_token( $order_id, $product_id ) {
	return $order_id . '-' . $product_id . '-' . substr( hash_hmac( 'sha256', $order_id . '|' . $product_id, wp_salt( 'auth' ) ), 0, 20 );
}
function pbfish_opinia_z_tokenu( $t ) {
	if ( ! preg_match( '/^(\d+)-(\d+)-([a-f0-9]{20})$/', (string) $t, $m ) ) return null;
	if ( ! hash_equals( pbfish_opinia_token( $m[1], $m[2] ), $t ) ) return null;
	$o = wc_get_order( (int) $m[1] );
	if ( ! $o ) return null;
	$pid = (int) $m[2];
	foreach ( $o->get_items() as $it ) {
		if ( in_array( $pid, array( (int) $it->get_product_id(), (int) $it->get_variation_id() ), true ) ) return array( $o, (int) $it->get_product_id() );
	}
	return null;
}
function pbfish_opinia_juz( $order_id, $product_id ) {
	return (bool) get_comments( array( 'post_id' => $product_id, 'type' => 'review', 'status' => 'all', 'count' => true, 'meta_key' => '_pb_order', 'meta_value' => $order_id ) );
}
function pbfish_opinia_link( $order_id, $product_id ) {
	return add_query_arg( 'pb_opinia', pbfish_opinia_token( $order_id, $product_id ), get_permalink( $product_id ) ) . '#opinie';
}

// ---------- Gwiazdki ----------
function pbfish_gwiazdki( $ocena, $rozmiar = 16 ) {
	$h = '<span class="pb-gw" style="--pb-gw:' . esc_attr( max( 0, min( 5, (float) $ocena ) ) / 5 * 100 ) . '%;font-size:' . (int) $rozmiar . 'px" aria-label="Ocena ' . esc_attr( wc_format_localized_decimal( round( $ocena, 1 ) ) ) . ' na 5"></span>';
	return $h;
}
function pbfish_opinie_slowo( $n ) {
	if ( 1 === $n ) return 'opinia';
	$r10 = $n % 10; $r100 = $n % 100;
	return ( $r10 >= 2 && $r10 <= 4 && ( $r100 < 12 || $r100 > 14 ) ) ? 'opinie' : 'opinii';
}

// Pod nazwą produktu: gwiazdki + średnia + liczba opinii (tylko gdy są opinie)
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product || ! $product->get_review_count() ) return;
	$n = (int) $product->get_review_count();
	echo '<a class="pb-ocena-gora" href="#opinie">' . pbfish_gwiazdki( $product->get_average_rating(), 17 ) . ' <b>' . esc_html( wc_format_localized_decimal( round( $product->get_average_rating(), 1 ) ) ) . '</b> <span>(' . $n . ' ' . pbfish_opinie_slowo( $n ) . ')</span></a>';
}, 6 );

// ---------- Sekcja „Opinie klientów” pod opisem (przed podobnymi produktami) ----------
add_action( 'woocommerce_after_single_product_summary', function () {
	global $product;
	if ( ! $product ) return;
	$pid   = $product->get_id();
	$lista = get_comments( array( 'post_id' => $pid, 'type' => 'review', 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
	$n     = count( $lista );
	if ( ! $n && empty( $_GET['pb_opinia'] ) && ! isset( $_GET['pb_opinia_ok'] ) && ! isset( $_GET['pb_opinia_blad'] ) ) return; // bez opinii – bez sekcji
	echo '<section id="opinie" class="pb-opinie"><h2>Opinie klientów' . ( $n ? ' <span>(' . $n . ')</span>' : '' ) . '</h2>';

	// komunikaty po wysłaniu / formularz z linku e-mail
	if ( isset( $_GET['pb_opinia_ok'] ) ) echo '<div class="pb-op-info pb-op-ok">Dziękujemy za opinię! Pojawi się na stronie po sprawdzeniu, zwykle w ciągu jednego dnia.</div>';
	if ( isset( $_GET['pb_opinia_blad'] ) ) echo '<div class="pb-op-info pb-op-err">' . esc_html( sanitize_text_field( wp_unslash( $_GET['pb_opinia_blad'] ) ) ) . '</div>';
	if ( ! empty( $_GET['pb_opinia'] ) ) {
		$t = sanitize_text_field( wp_unslash( $_GET['pb_opinia'] ) );
		$d = pbfish_opinia_z_tokenu( $t );
		if ( ! $d || $d[1] !== $pid ) echo '<div class="pb-op-info pb-op-err">Link do opinii jest nieprawidłowy. Napisz do nas, wyślemy nowy.</div>';
		elseif ( pbfish_opinia_juz( $d[0]->get_id(), $pid ) ) echo '<div class="pb-op-info">Opinia o tym produkcie z Twojego zamówienia została już wysłana – dziękujemy!</div>';
		else {
			$imie = trim( $d[0]->get_billing_first_name() . ' ' . mb_substr( $d[0]->get_billing_last_name(), 0, 1 ) . ( $d[0]->get_billing_last_name() ? '.' : '' ) );
			echo '<form class="pb-op-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<h3>Twoja opinia o produkcie</h3>';
			echo '<div class="pb-op-gw" role="radiogroup" aria-label="Ocena">';
			for ( $i = 5; $i >= 1; $i-- ) echo '<input type="radio" id="pb-g' . $i . '" name="ocena" value="' . $i . '" required><label for="pb-g' . $i . '" title="' . $i . ' na 5">★</label>';
			echo '</div>';
			echo '<p><label>Twoja opinia<textarea name="tresc" rows="5" minlength="10" maxlength="3000" required placeholder="Jak sprawdza się na łowisku? Co Ci się podoba, a co nie?"></textarea></label></p>';
			echo '<p><label>Podpis (widoczny przy opinii)<input type="text" name="podpis" maxlength="40" value="' . esc_attr( $imie ) . '"></label></p>';
			echo '<input type="hidden" name="action" value="pbfish_opinia"><input type="hidden" name="t" value="' . esc_attr( $t ) . '">';
			echo '<button type="submit" class="button primary">Wyślij opinię</button></form>';
		}
	}

	if ( $n ) {
		$suma = 0; $roz = array_fill( 1, 5, 0 );
		foreach ( $lista as $c ) { $o = max( 1, min( 5, (int) get_comment_meta( $c->comment_ID, 'rating', true ) ) ); $suma += $o; $roz[ $o ]++; }
		$sr = $suma / $n;
		echo '<div class="pb-op-g"><div class="pb-op-sr"><div class="pb-op-liczba">' . esc_html( wc_format_localized_decimal( round( $sr, 1 ) ) ) . '</div>' . pbfish_gwiazdki( $sr, 20 ) . '<div class="pb-op-ile">' . $n . ' ' . pbfish_opinie_slowo( $n ) . '</div></div><div class="pb-op-roz">';
		for ( $i = 5; $i >= 1; $i-- ) echo '<div><span>' . $i . ' ★</span><i><b style="width:' . round( $roz[ $i ] / $n * 100 ) . '%"></b></i><span>' . $roz[ $i ] . '</span></div>';
		echo '</div></div><ul class="pb-op-lista">';
		foreach ( $lista as $c ) {
			$o = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			echo '<li><div class="pb-op-gl">' . pbfish_gwiazdki( $o, 15 ) . ' <b>' . esc_html( $c->comment_author ) . '</b>' . ( get_comment_meta( $c->comment_ID, 'verified', true ) ? ' <span class="pb-op-zw">✓ ' . ( 'allegro' === get_comment_meta( $c->comment_ID, '_pb_zrodlo', true ) ? 'Zakup w PB Fish na Allegro' : 'Zweryfikowany zakup' ) . '</span>' : '' ) . ' <time>' . esc_html( date_i18n( 'j.m.Y', strtotime( $c->comment_date ) ) ) . '</time></div><div class="pb-op-t">' . wpautop( esc_html( $c->comment_content ) ) . '</div>';
			$odp = get_comments( array( 'parent' => $c->comment_ID, 'status' => 'approve' ) );
			foreach ( $odp as $r ) echo '<div class="pb-op-odp"><b>Odpowiedź PB Fish:</b> ' . esc_html( $r->comment_content ) . '</div>';
			echo '</li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pb-op-brak">Ten produkt nie ma jeszcze opinii.</p>';
	}
	echo '<p class="pb-op-zasady">Opinie pochodzą wyłącznie od klientów, którzy kupili produkt u nas: w tym sklepie (przez osobisty link wysyłany e-mailem po realizacji zamówienia) lub w naszej ofercie na Allegro (przeniesione bez zmian treści i oceny, z oznaczeniem „Zakup w PB Fish na Allegro”). Publikujemy wszystkie opinie, pozytywne i negatywne; usuwamy jedynie treści obraźliwe lub niezwiązane z produktem.</p>';
	echo '</section>';
}, 15 );

// ---------- Zapis opinii z formularza ----------
function pbfish_opinia_zapis() {
	$t   = sanitize_text_field( wp_unslash( $_POST['t'] ?? '' ) );
	$d   = pbfish_opinia_z_tokenu( $t );
	$wroc = function ( $pid, $arg ) use ( $t ) { wp_safe_redirect( add_query_arg( $arg, get_permalink( $pid ) ) . '#opinie' ); exit; };
	if ( ! $d ) wp_die( 'Link do opinii jest nieprawidłowy.', 'PB Fish', array( 'response' => 400 ) );
	list( $o, $pid ) = $d;
	if ( pbfish_opinia_juz( $o->get_id(), $pid ) ) $wroc( $pid, array( 'pb_opinia_ok' => 1 ) );
	$ocena = (int) ( $_POST['ocena'] ?? 0 );
	$tresc = trim( sanitize_textarea_field( wp_unslash( $_POST['tresc'] ?? '' ) ) );
	$podpis = trim( sanitize_text_field( wp_unslash( $_POST['podpis'] ?? '' ) ) ) ?: 'Klient';
	if ( $ocena < 1 || $ocena > 5 || mb_strlen( $tresc ) < 10 ) $wroc( $pid, array( 'pb_opinia' => $t, 'pb_opinia_blad' => 'Wybierz liczbę gwiazdek i napisz co najmniej kilka słów.' ) );
	$id = wp_insert_comment( array(
		'comment_post_ID' => $pid, 'comment_author' => mb_substr( $podpis, 0, 40 ), 'comment_author_email' => $o->get_billing_email(),
		'comment_content' => $tresc, 'comment_type' => 'review', 'comment_approved' => 0, 'user_id' => (int) $o->get_customer_id(),
		'comment_author_IP' => WC_Geolocation::get_ip_address(), 'comment_agent' => substr( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 254 ),
	) );
	if ( $id ) {
		add_comment_meta( $id, 'rating', $ocena, true );
		add_comment_meta( $id, 'verified', 1, true );
		add_comment_meta( $id, '_pb_order', $o->get_id(), true );
		$o->add_order_note( 'Klient wystawił opinię (' . $ocena . '/5) o: ' . get_the_title( $pid ) . ' – czeka na zatwierdzenie w Produkty → Opinie.' );
		wp_notify_moderator( $id );
	}
	$wroc( $pid, array( 'pb_opinia_ok' => 1 ) );
}
add_action( 'admin_post_nopriv_pbfish_opinia', 'pbfish_opinia_zapis' );
add_action( 'admin_post_pbfish_opinia', 'pbfish_opinia_zapis' );

// ---------- Zgoda przy zamówieniu (RODO: prośba o opinię tylko za zgodą) ----------
add_action( 'woocommerce_init', function () {
	if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		woocommerce_register_additional_checkout_field( array( 'id' => 'pbfish/opinia', 'label' => 'Wyślijcie mi jeden e-mail z prośbą o ocenę zakupu', 'location' => 'order', 'type' => 'checkbox' ) );
	}
} );

// ---------- E-mail z prośbą o opinię ----------
add_action( 'woocommerce_order_status_completed', function ( $order_id ) {
	$o = wc_get_order( $order_id );
	if ( ! $o || ! $o->get_meta( '_wc_other/pbfish/opinia' ) || $o->get_meta( '_pb_opinia_wyslana' ) ) return;
	if ( function_exists( 'as_schedule_single_action' ) && ! as_next_scheduled_action( 'pbfish_prosba_opinia', array( (int) $order_id ) ) ) {
		as_schedule_single_action( time() + PBFISH_OPINIA_DNI * DAY_IN_SECONDS, 'pbfish_prosba_opinia', array( (int) $order_id ), 'pbfish' );
	}
} );
add_action( 'pbfish_prosba_opinia', 'pbfish_wyslij_prosbe' );
function pbfish_wyslij_prosbe( $order_id, $recznie = false ) {
	$o = wc_get_order( $order_id );
	if ( ! $o || ! is_email( $o->get_billing_email() ) ) return false;
	if ( ! $recznie && ( $o->get_meta( '_pb_opinia_wyslana' ) || ! $o->has_status( 'completed' ) ) ) return false;
	$poz = '';
	$byly = array();
	foreach ( $o->get_items() as $it ) {
		$pid = (int) $it->get_product_id();
		if ( isset( $byly[ $pid ] ) || ! get_post( $pid ) || pbfish_opinia_juz( $o->get_id(), $pid ) ) continue;
		$byly[ $pid ] = 1;
		$p   = wc_get_product( $pid );
		$img = $p ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : '';
		$nazwa = preg_split( '/\s+[–-]\s+/u', get_the_title( $pid ), 2 )[0];
		$poz .= '<tr><td style="padding:10px 0;width:76px">' . ( $img ? '<img src="' . esc_url( $img ) . '" width="64" height="64" style="border-radius:6px;object-fit:contain;background:#f3f6f8" alt="">' : '' ) . '</td>'
			. '<td style="padding:10px 12px;font-size:15px;color:#13303d"><b>' . esc_html( $nazwa ) . '</b></td>'
			. '<td style="padding:10px 0;text-align:right"><a href="' . esc_url( pbfish_opinia_link( $o->get_id(), $pid ) ) . '" style="display:inline-block;background:#e07a1f;color:#fff;text-decoration:none;font-weight:700;padding:10px 16px;border-radius:6px">Oceń ★</a></td></tr>';
	}
	if ( ! $poz ) return false;
	$tresc = '<p>Dzień dobry' . ( $o->get_billing_first_name() ? ' ' . esc_html( $o->get_billing_first_name() ) : '' ) . ',</p>'
		. '<p>dziękujemy za zakupy w PB Fish (zamówienie nr ' . esc_html( $o->get_order_number() ) . '). Jak sprawdza się sprzęt? Twoja opinia pomoże innym wędkarzom w wyborze, a nam – w doborze oferty. Zajmie to minutę.</p>'
		. '<table style="width:100%;border-collapse:collapse">' . $poz . '</table>'
		. '<p style="color:#6b7c85;font-size:13px">Link jest osobisty – działa tylko dla produktów z Twojego zamówienia. To jedyna taka wiadomość; nie wyślemy kolejnych próśb.</p>';
	$m = WC()->mailer();
	$ok = $m->send( $o->get_billing_email(), 'Jak oceniasz zakupy w PB Fish?', $m->wrap_message( 'Jak oceniasz zakupy?', $tresc ), "Content-Type: text/html\r\n" );
	if ( $ok ) { $o->update_meta_data( '_pb_opinia_wyslana', current_time( 'mysql' ) ); $o->add_order_note( 'Wysłano e-mail z prośbą o opinię' . ( $recznie ? ' (ręcznie z panelu)' : '' ) . '.' ); $o->save(); }
	return $ok;
}

// ---------- Panel zamówienia: ręczne wysłanie prośby (gdy klient zgodził się np. telefonicznie) ----------
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $o ) {
	if ( ! $o || ! $o->get_id() ) return;
	$wys = $o->get_meta( '_pb_opinia_wyslana' );
	$zg  = $o->get_meta( '_wc_other/pbfish/opinia' );
	echo '<p class="pb-op-adm" style="clear:both;margin-top:10px">Prośba o opinię: <b>' . ( $wys ? 'wysłana ' . esc_html( mysql2date( 'j.m.Y', $wys ) ) : ( $zg ? 'klient się zgodził – wyślemy ' . PBFISH_OPINIA_DNI . ' dni po wysyłce' : 'brak zgody klienta' ) ) . '</b>';
	if ( ! $wys && is_email( $o->get_billing_email() ) ) echo ' · <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pbfish_opinia_teraz&id=' . $o->get_id() ), 'pb_op_' . $o->get_id() ) ) . '">wyślij teraz</a>';
	echo '</p>';
}, 20 );
add_action( 'admin_post_pbfish_opinia_teraz', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	if ( ! current_user_can( 'edit_shop_orders' ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'pb_op_' . $id ) ) wp_die( 'Brak uprawnień.' );
	pbfish_wyslij_prosbe( $id, true );
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $id ) );
	exit;
} );

// ---------- Wygląd ----------
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return; ?>
<style>
.pb-gw { display:inline-block; position:relative; line-height:1; letter-spacing:2px; color:#d5dde2; vertical-align:-1px; }
.pb-gw::before { content:"★★★★★"; }
.pb-gw::after { content:"★★★★★"; position:absolute; left:0; top:0; width:var(--pb-gw); overflow:hidden; color:#f2a900; white-space:nowrap; }
.pb-ocena-gora { display:inline-flex; align-items:center; gap:6px; margin:-8px 0 14px; font-size:14px; color:#13303d; }
.pb-ocena-gora span { color:#6b7c85; text-decoration:underline; }
.pb-opinie { margin:34px 0 10px; padding-top:26px; border-top:1px solid #e3e9ee; }
.pb-opinie h2 { font-size:22px; margin-bottom:16px; } .pb-opinie h2 span { color:#6b7c85; font-weight:400; }
.pb-op-g { display:flex; gap:36px; align-items:center; flex-wrap:wrap; padding:18px 22px; background:#f4f7f9; border:1px solid #e3e9ee; border-radius:10px; margin-bottom:18px; max-width:720px; }
.pb-op-sr { text-align:center; min-width:120px; } .pb-op-liczba { font-size:40px; font-weight:800; color:#13303d; line-height:1; margin-bottom:6px; }
.pb-op-ile { font-size:13px; color:#6b7c85; margin-top:4px; }
.pb-op-roz { flex:1; min-width:220px; } .pb-op-roz div { display:flex; align-items:center; gap:10px; font-size:13px; color:#5d6f78; margin:3px 0; }
.pb-op-roz i { flex:1; height:8px; background:#e3e9ee; border-radius:4px; overflow:hidden; } .pb-op-roz b { display:block; height:100%; background:#f2a900; }
.pb-op-lista { list-style:none; margin:0; padding:0; max-width:900px; } .pb-op-lista li { padding:16px 0; border-bottom:1px solid #e3e9ee; margin:0; }
.pb-op-gl { display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:14px; color:#13303d; } .pb-op-gl time { color:#8a9aa2; font-size:13px; margin-left:auto; }
.pb-op-zw { color:#14692b; font-size:12px; font-weight:600; }
.pb-op-t { margin-top:6px; font-size:15px; line-height:1.6; } .pb-op-t p { margin:0 0 .5em; }
.pb-op-odp { margin-top:8px; padding:10px 14px; background:#f4f7f9; border-left:3px solid #0b4f6c; font-size:14px; }
.pb-op-brak { color:#5d6f78; }
.pb-op-zasady { font-size:12.5px; color:#8a9aa2; max-width:720px; margin-top:14px; }
.pb-op-info { padding:12px 16px; border-radius:8px; background:#e3eef3; color:#0b4f6c; margin-bottom:16px; max-width:720px; } .pb-op-ok { background:#d7f0dd; color:#14692b; } .pb-op-err { background:#fbdcdc; color:#b11d1d; }
.pb-op-form { max-width:720px; padding:20px 22px; border:2px solid #e07a1f; border-radius:10px; background:#fff8f1; margin-bottom:20px; }
.pb-op-form h3 { font-size:18px; margin-bottom:6px; } .pb-op-form label { font-weight:600; display:block; } .pb-op-form textarea, .pb-op-form input[type=text] { margin-top:4px; font-weight:400; }
.pb-op-gw { display:inline-flex; flex-direction:row-reverse; gap:2px; margin-bottom:10px; }
.pb-op-gw input { position:absolute; opacity:0; width:1px; height:1px; }
.pb-op-gw label { font-size:34px; color:#d5dde2; cursor:pointer; line-height:1; font-weight:400; }
.pb-op-gw label:hover, .pb-op-gw label:hover ~ label, .pb-op-gw input:checked ~ label { color:#f2a900; }
.pb-op-gw input:focus-visible + label { outline:2px solid #0b4f6c; }
</style>
<?php } );

// Bez drugiego (standardowego) rzędu gwiazdek WooCommerce – mamy własny pod nazwą.
add_action( 'wp', function () { remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 ); } );


// ---------- Panel produktu: dodanie opinii z Allegro (zakup w naszej ofercie na Allegro) ----------
add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'pb-opinia-allegro', 'Dodaj opinię klienta z Allegro', function ( $post ) {
		$n = get_comments( array( 'post_id' => $post->ID, 'type' => 'review', 'status' => 'all', 'count' => true ) );
		echo '<p class="description">Tylko opinie z <b>naszych</b> sprzedaży tego produktu na Allegro. Przepisz treść i ocenę <b>bez zmian</b>, podpis = nick z Allegro. Opinia od razu jest widoczna z oznaczeniem „Zakup w PB Fish na Allegro”.</p>';
		echo '<p><label>Nick z Allegro<br><input type="text" name="pb_al_nick" style="width:100%" maxlength="40"></label></p>';
		echo '<p><label>Ocena<br><select name="pb_al_ocena"><option value="5">★★★★★ 5</option><option value="4">★★★★ 4</option><option value="3">★★★ 3</option><option value="2">★★ 2</option><option value="1">★ 1</option></select></label></p>';
		echo '<p><label>Treść opinii<br><textarea name="pb_al_tresc" rows="4" style="width:100%"></textarea></label></p>';
		echo '<p><label>Data opinii na Allegro<br><input type="date" name="pb_al_data" value="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label></p>';
		echo '<p class="description">Kliknij <b>Aktualizuj</b> produkt, aby dodać. Każda opinia osobno. Opinie tego produktu: <b>' . (int) $n . '</b> – <a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=product-reviews' ) ) . '">edytuj / usuń w Produkty → Opinie</a>.</p>';
		wp_nonce_field( 'pb_al_' . $post->ID, 'pb_al_nonce' );
	}, 'product', 'side', 'low' );
} );
add_action( 'save_post_product', function ( $pid ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( empty( $_POST['pb_al_nonce'] ) || ! wp_verify_nonce( $_POST['pb_al_nonce'], 'pb_al_' . $pid ) || ! current_user_can( 'edit_post', $pid ) ) return;
	$tresc = trim( sanitize_textarea_field( wp_unslash( $_POST['pb_al_tresc'] ?? '' ) ) );
	if ( '' === $tresc ) return;
	$ocena = max( 1, min( 5, (int) ( $_POST['pb_al_ocena'] ?? 5 ) ) );
	$nick  = trim( sanitize_text_field( wp_unslash( $_POST['pb_al_nick'] ?? '' ) ) ) ?: 'Klient Allegro';
	$data  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_POST['pb_al_data'] ?? '' ) ? $_POST['pb_al_data'] . ' 12:00:00' : current_time( 'mysql' );
	$id = wp_insert_comment( array( 'comment_post_ID' => $pid, 'comment_author' => mb_substr( $nick, 0, 40 ), 'comment_author_email' => '', 'comment_content' => $tresc,
		'comment_type' => 'review', 'comment_approved' => 1, 'comment_date' => $data, 'comment_date_gmt' => get_gmt_from_date( $data ), 'user_id' => 0 ) );
	if ( $id ) {
		add_comment_meta( $id, 'rating', $ocena, true );
		add_comment_meta( $id, 'verified', 1, true );
		add_comment_meta( $id, '_pb_zrodlo', 'allegro', true );
		if ( class_exists( 'WC_Comments' ) ) WC_Comments::clear_transients( $pid );
	}
}, 20 );
