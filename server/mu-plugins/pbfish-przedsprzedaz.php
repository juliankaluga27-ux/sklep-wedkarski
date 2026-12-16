<?php
/**
 * Plugin Name: PB Fish – przedsprzedaż (czas wysyłki produktu)
 * Description: Pole „Czas wysyłki” w edycji produktu (Dane produktu → Magazyn): 24 h (domyślnie) albo przedsprzedaż – wysyłka do N dni.
 *              Przedsprzedaż: komunikat na karcie produktu, w koszyku i zamówieniu (meta pozycji „Wysyłka”, widoczna w mailach i panelu),
 *              tekst maili o czasie wysyłki, handlingTime w danych Google. Po przyjeździe towaru: ustaw „24 h”. Wersja 2026-12-07.
 */
defined( 'ABSPATH' ) || exit;

/** Dni przedsprzedaży produktu (wariant → rodzic); 0 = zwykła wysyłka 24 h.
 *  „W drodze” (2026-12-12): SKU z meta _pb_w_drodze > 0 – najpierw sprzedajemy sztuki z półki (24 h), a gdy stan <= 0,
 *  przedsprzedaż do _pb_w_drodze_dni (domyślnie 7) – maksymalnie tyle, ile jedzie w dostawie. */
function pbfish_przed_dni( $p ) {
	if ( is_numeric( $p ) ) $p = wc_get_product( $p );
	if ( ! $p instanceof WC_Product ) return 0;
	$id = $p->is_type( 'variation' ) ? $p->get_parent_id() : $p->get_id();
	$d  = max( 0, (int) get_post_meta( $id, '_pb_wysylka_dni', true ) );
	if ( ! $p->is_type( 'variable' ) && pbfish_w_drodze( $p ) > 0 && (int) $p->get_stock_quantity() <= 0 ) $d = max( $d, pbfish_w_drodze_dni( $p ) );
	// Produkt z wariantami: przedsprzedaż, gdy WSZYSTKIE dostępne warianty są w drodze (bez stanu) – najkrótszy termin.
	if ( ! $d && $p->is_type( 'variable' ) ) { $s = pbfish_warianty_przed( $p ); if ( $s['wszystkie'] ) $d = $s['min']; }
	return $d;
}
/** Warianty w przedsprzedaży: ['wszystkie' => bool, 'jakies' => bool, 'min' => dni, 'max' => dni] (bez dni rodzica). */
function pbfish_warianty_przed( $p ) {
	static $c = array();
	$id = $p->get_id();
	if ( isset( $c[ $id ] ) ) return $c[ $id ];
	$r = array( 'wszystkie' => false, 'jakies' => false, 'min' => 0, 'max' => 0 ); $n = 0; $pre = 0;
	foreach ( $p->get_children() as $cid ) {
		$v = wc_get_product( $cid );
		if ( ! $v || ! $v->is_in_stock() || 'publish' !== $v->get_status() ) continue;
		$n++;
		if ( pbfish_w_drodze( $v ) > 0 && (int) $v->get_stock_quantity() <= 0 ) {
			$pre++; $dd = pbfish_w_drodze_dni( $v );
			$r['min'] = $r['min'] ? min( $r['min'], $dd ) : $dd; $r['max'] = max( $r['max'], $dd );
		}
	}
	$r['jakies'] = $pre > 0; $r['wszystkie'] = $n > 0 && $pre === $n;
	return $c[ $id ] = $r;
}
/** Opis stanu do panelu: „półka: N · jedzie: W (S już sprzedane, F wolne)”. Stan ujemny = sprzedane z dostawy, która jeszcze nie dotarła. */
function pbfish_stan_opis( $p, $krotko = false ) {
	if ( ! $p instanceof WC_Product || ! $p->managing_stock() ) return 'stan —';
	$st = (int) $p->get_stock_quantity(); $w = pbfish_w_drodze( $p );
	$s = 'półka: <b>' . max( 0, $st ) . '</b>';
	if ( $w ) {
		$sprzed = max( 0, -$st ); $wolne = max( 0, $w + min( 0, $st ) );
		$s .= ' · jedzie: <b>' . $w . '</b>' . ( $sprzed ? ' (' . $sprzed . ( $krotko ? ' sprzed.' : ' już sprzedane' ) . ', ' . $wolne . ' wolne)' : '' );
	} elseif ( $st < 0 ) {
		$s .= ' · <b style="color:#b11d1d">stan ' . $st . ' – sprzedano więcej niż było</b>';
	}
	return $s;
}
/** Ile sztuk jedzie w dostawie (dla SKU – produkt prosty albo wariant). */
function pbfish_w_drodze( $p ) { return $p instanceof WC_Product ? max( 0, (int) $p->get_meta( '_pb_w_drodze' ) ) : 0; }
function pbfish_w_drodze_dni( $p ) { $d = (int) $p->get_meta( '_pb_w_drodze_dni' ); return $d > 0 ? $d : 7; }
/** Ile jeszcze można kupić: półka + pozostała dostawa (sprzedaż „na dostawę” obniża stan poniżej zera). */
function pbfish_w_drodze_max( $p ) { return max( 0, (int) $p->get_stock_quantity() + pbfish_w_drodze( $p ) ); }
/** Ile sztuk z danej ilości pójdzie z dostawy (część ponad stan półki). */
function pbfish_w_drodze_z_dostawy( $p, $ile ) { return pbfish_w_drodze( $p ) ? max( 0, (int) $ile - max( 0, (int) $p->get_stock_quantity() ) ) : 0; }
function pbfish_przed_tekst( $dni ) { return 'Przedsprzedaż – wysyłka do ' . (int) $dni . ' dni'; }

/** Najdłuższa przedsprzedaż w zamówieniu (z meta pozycji zapisanej przy zakupie). */
function pbfish_przed_zamowienie( $order ) {
	$max = 0;
	if ( $order instanceof WC_Order ) foreach ( $order->get_items() as $it ) $max = max( $max, (int) $it->get_meta( '_pb_wysylka_dni' ) );
	return $max;
}

// ---------- Panel: pole w zakładce Magazyn ----------
add_action( 'woocommerce_product_options_stock_status', function () {
	woocommerce_wp_select( array( 'id' => '_pb_wysylka_dni', 'label' => 'Czas wysyłki',
		'options' => array( '' => 'Wysyłka w 24 h (towar na miejscu)', '3' => 'Przedsprzedaż – do 3 dni', '6' => 'Przedsprzedaż – do 6 dni', '10' => 'Przedsprzedaż – do 10 dni', '14' => 'Przedsprzedaż – do 14 dni' ),
		'desc_tip' => true, 'description' => 'Przedsprzedaż: klient widzi czas wysyłki na karcie, w koszyku i w mailu. Gdy towar dojdzie – ustaw „24 h”.' ) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $p ) {
	if ( isset( $_POST['_pb_wysylka_dni'] ) ) {
		$d = (int) $_POST['_pb_wysylka_dni'];
		$d ? $p->update_meta_data( '_pb_wysylka_dni', $d ) : $p->delete_meta_data( '_pb_wysylka_dni' );
	}
} );

// ---------- Panel: „W drodze” – pola przy produkcie prostym (Magazyn) i przy każdym wariancie (2026-12-12) ----------
// W drodze (szt.) = ile jedzie w dostawie; Dni = przedsprzedaż, gdy półka pusta; „Towar dojechał” = dodaj do stanu i wyczyść.
function pbfish_w_drodze_pola_html( $p, $sfx = '', $wariant = false ) {
	$w = $p ? pbfish_w_drodze( $p ) : 0; $d = $p ? (int) $p->get_meta( '_pb_w_drodze_dni' ) : 0;
	$f = function ( $id, $label, $val, $opis, $extra = '' ) use ( $sfx, $wariant ) {
		$cls = $wariant ? 'form-row' : 'form-field';
		return '<p class="' . $cls . ' ' . $id . '_field"><label for="' . $id . $sfx . '"' . ( $wariant ? ' style="display:block"' : '' ) . '>' . $label . '</label>'
			. '<input type="number" min="0" step="1" class="short" style="width:80px" name="' . $id . $sfx . '" id="' . $id . $sfx . '" value="' . esc_attr( $val ) . '" ' . $extra . '>'
			. ' <span class="description" style="display:block;color:#646970">' . $opis . '</span></p>';
	};
	echo '<div class="pb-w-drodze" style="border-left:3px solid #e07a1f;padding:4px 0 4px 8px;margin:6px 0;' . ( $wariant ? 'clear:both;' : '' ) . '">';
	echo '<p style="margin:4px 0 2px;font-weight:600;color:#0b4f6c">Towar w drodze (najpierw z półki, potem z dostawy)</p>';
	echo $f( '_pb_w_drodze', 'W drodze (szt.)', $w ?: '', 'Ile sztuk jedzie w dostawie. Puste/0 = nic nie jedzie.' );
	echo $f( '_pb_w_drodze_dni', 'Dni wysyłki z dostawy', $d ?: '', 'Gdy półka pusta: „Przedsprzedaż – wysyłka do N dni”. Puste = 7.' );
	if ( $w ) echo '<p class="' . ( $wariant ? 'form-row form-row-full' : 'form-field' ) . '"><label><input type="checkbox" name="_pb_w_drodze_przyjmij' . $sfx . '" value="1"> <b>Towar dojechał</b> – dodaj ' . $w . ' szt. do stanu i wyczyść „W drodze”</label></p>';
	// Korekta stanu +/- (2026-12-15): anulowanie/zwrot na Allegro po zapłacie (+1), sprzedaż poza sklepem i Allegro (-1) – bez liczenia stanu docelowego
	$kl = $wariant ? 'form-row form-row-full' : 'form-field';
	echo '<p class="' . $kl . ' _pb_korekta_field"><label for="_pb_korekta' . $sfx . '"' . ( $wariant ? ' style="display:block"' : '' ) . '>Korekta stanu (szt.)</label>'
		. '<input type="number" step="1" style="width:80px" name="_pb_korekta' . $sfx . '" id="_pb_korekta' . $sfx . '" placeholder="np. +1" value=""> '
		. '<input type="text" style="width:220px" name="_pb_korekta_powod' . $sfx . '" placeholder="powód, np. anulowanie Allegro" value="">'
		. ' <span class="description" style="display:block;color:#646970">+1 = oddaj sztukę (anulowanie / zwrot), −1 = zdejmij (sprzedaż poza sklepem i Allegro). Dodaje się do stanu po zapisaniu.</span></p>';
	$hist = $p ? $p->get_meta( '_pb_korekty' ) : array();
	$hist = is_array( $hist ) ? array_values( array_filter( $hist, 'is_array' ) ) : array(); // puste pole = brak historii (nie [""])
	if ( $hist ) {
		echo '<p class="' . $kl . '" style="font-size:12px;color:#646970;margin-top:0">Ostatnie korekty: ';
		foreach ( array_slice( array_reverse( $hist ), 0, 3 ) as $h ) echo esc_html( $h['d'] . ' ' . ( $h['n'] > 0 ? '+' : '' ) . $h['n'] . ' (' . $h['s1'] . '→' . $h['s2'] . ( $h['p'] ? ', ' . $h['p'] : '' ) . ')' ) . '; ';
		echo '</p>';
	}
	echo '<div style="clear:both"></div></div>';
}
/** Zapis pól z formularza; $sfx = '' (produkt) lub '[N]' (wariant). Zwraca true, gdy coś zmieniono. */
function pbfish_w_drodze_zapisz( $p, $i = null ) {
	$get = function ( $k ) use ( $i ) { if ( null === $i ) return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : null; return isset( $_POST[ $k ][ $i ] ) ? wp_unslash( $_POST[ $k ][ $i ] ) : null; };
	$w = $get( '_pb_w_drodze' ); if ( null === $w ) return; // pola nie było w formularzu – nic nie ruszamy
	$kor = (int) $get( '_pb_korekta' );
	if ( $kor && $p->managing_stock() ) { // korekta +/- do stanu z formularza, z historią (ostatnie 20)
		$s1 = (int) $p->get_stock_quantity(); $p->set_stock_quantity( $s1 + $kor );
		$hist = $p->get_meta( '_pb_korekty' ); $hist = is_array( $hist ) ? array_values( array_filter( $hist, 'is_array' ) ) : array();
		$hist[] = array( 'd' => wp_date( 'Y-m-d H:i' ), 'n' => $kor, 's1' => $s1, 's2' => $s1 + $kor, 'p' => sanitize_text_field( (string) $get( '_pb_korekta_powod' ) ), 'u' => get_current_user_id() );
		$p->update_meta_data( '_pb_korekty', array_slice( $hist, -20 ) );
	}
	$w = max( 0, (int) $w ); $d = max( 0, (int) $get( '_pb_w_drodze_dni' ) ); $stare = pbfish_w_drodze( $p );
	if ( $get( '_pb_w_drodze_przyjmij' ) && $stare ) { // towar dojechał: stan z formularza + dostawa
		$p->set_stock_quantity( (int) $p->get_stock_quantity() + $stare );
		$w = 0;
	}
	if ( $w ) {
		$p->update_meta_data( '_pb_w_drodze', $w );
		$d ? $p->update_meta_data( '_pb_w_drodze_dni', $d ) : $p->delete_meta_data( '_pb_w_drodze_dni' );
		$p->set_manage_stock( true ); $p->set_backorders( 'yes' ); // sprzedaż ponad półkę (limit = stan + w drodze)
	} elseif ( $stare ) {
		$p->delete_meta_data( '_pb_w_drodze' ); $p->delete_meta_data( '_pb_w_drodze_dni' ); $p->set_backorders( 'no' );
	}
}
add_action( 'woocommerce_product_options_stock_fields', function () {
	global $product_object;
	if ( $product_object instanceof WC_Product && ! $product_object->is_type( 'simple' ) ) return;
	echo '<div class="show_if_simple">'; pbfish_w_drodze_pola_html( $product_object ); echo '</div>';
} );
add_action( 'woocommerce_admin_process_product_object', function ( $p ) { if ( $p->is_type( 'simple' ) ) pbfish_w_drodze_zapisz( $p ); }, 20 );
add_action( 'woocommerce_variation_options_inventory', function ( $loop, $data, $variation ) {
	pbfish_w_drodze_pola_html( wc_get_product( $variation->ID ), '[' . (int) $loop . ']', true );
}, 10, 3 );
add_action( 'woocommerce_admin_process_variation_object', function ( $v, $i ) { pbfish_w_drodze_zapisz( $v, (int) $i ); }, 10, 2 );
// lista produktów w panelu: oznaczenie przy stanie
// Lista produktów w panelu – jedno oznaczenie dla obu sposobów przedsprzedaży (2026-12-12):
// „Przedsprzedaż N dni” + „w drodze: X szt.” zamiast „W magazynie” (czas wysyłki przy produkcie, stan = sztuki z dostawy)
// albo „Na zamówienie (0)” (towar „w drodze”: stan 0 + _pb_w_drodze). Towar częściowo na półce: stan + „w drodze: X szt.”.
add_filter( 'woocommerce_admin_stock_html', function ( $html, $p ) {
	$el = $p->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $p->get_children() ) ) : array( $p );
	$w = 0; $st = 0;
	foreach ( $el as $i ) { $w += pbfish_w_drodze( $i ); $st += max( 0, (int) $i->get_stock_quantity() ); }
	$d = pbfish_przed_dni( $p );
	$dr = function ( $x ) { return $x ? '<br><span style="color:#0b4f6c;font-weight:600">w drodze: ' . $x . ' szt.</span>' : ''; };
	if ( $p->is_type( 'variable' ) && count( $el ) > 1 ) { // rozpiska wag: półka / jedzie (2026-12-15)
		$r = '';
		foreach ( $el as $i ) {
			if ( 'publish' !== $i->get_status() ) continue;
			$r .= '<br><span style="font-size:12px;white-space:nowrap">' . esc_html( $i->get_meta( '_pb_waga' ) ?: implode( ' ', $i->get_attributes() ) ) . ': ' . pbfish_stan_opis( $i, true ) . '</span>';
		}
	}
	if ( $d ) return '<mark class="onbackorder" style="color:#e07a1f;font-weight:600;background:none">Przedsprzedaż ' . $d . ' dni</mark>' . $dr( $w ?: $st ) . ( $r ?? '' );
	return $html . $dr( $w ) . ( $r ?? '' );
}, 10, 2 );

// ---------- Koszyk / zamówienie ----------
add_filter( 'woocommerce_get_item_data', function ( $data, $item ) {
	$pr = $item['data'] ?? null;
	if ( $pr instanceof WC_Product && ! pbfish_przed_dni( $pr ) && ( $zd = pbfish_w_drodze_z_dostawy( $pr, $item['quantity'] ?? 1 ) ) > 0 ) {
		$od = (int) $item['quantity'] - $zd;
		$data[] = array( 'key' => 'Wysyłka', 'value' => $od . ' szt. od ręki, ' . $zd . ' szt. z dostawy – całość wyślemy do ' . pbfish_w_drodze_dni( $pr ) . ' dni', 'display' => $od . ' szt. od ręki, ' . $zd . ' szt. z dostawy – całość wyślemy do ' . pbfish_w_drodze_dni( $pr ) . ' dni' );
		return $data;
	}
	$d = pbfish_przed_dni( $item['data'] ?? null );
	if ( $d ) $data[] = array( 'key' => 'Wysyłka', 'value' => 'przedsprzedaż – do ' . $d . ' dni', 'display' => 'przedsprzedaż – do ' . $d . ' dni' );
	return $data;
}, 10, 2 );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	$pr = $values['data'] ?? null;
	if ( $pr instanceof WC_Product && ! pbfish_przed_dni( $pr ) && ( $zd = pbfish_w_drodze_z_dostawy( $pr, $values['quantity'] ?? 1 ) ) > 0 ) {
		$dd = pbfish_w_drodze_dni( $pr );
		$item->add_meta_data( 'Wysyłka', ( (int) $values['quantity'] - $zd ) . ' szt. od ręki, ' . $zd . ' szt. z dostawy – całość do ' . $dd . ' dni', true ); $item->add_meta_data( '_pb_wysylka_dni', $dd, true );
		return;
	}
	$d = pbfish_przed_dni( $values['data'] ?? null );
	if ( $d ) { $item->add_meta_data( 'Wysyłka', 'przedsprzedaż – do ' . $d . ' dni', true ); $item->add_meta_data( '_pb_wysylka_dni', $d, true ); }
}, 10, 3 );

// ---------- Dane Google: czas przygotowania wysyłki ----------
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return $data;
	$d = pbfish_przed_dni( get_queried_object_id() );
	if ( ! $d ) return $data;
	$fix = function ( &$n ) use ( &$fix, $d ) {
		if ( ! is_array( $n ) ) return;
		if ( isset( $n['handlingTime']['maxValue'] ) ) $n['handlingTime']['maxValue'] = $d;
		// dostępność zgodna z feedem Google (preorder) – 2026-12-11
		// (towar „w drodze” ze stanem 0 = onbackorder → Rank Math daje BackOrder – też PreOrder, 2026-12-12)
		if ( isset( $n['availability'] ) && preg_match( '/InStock|BackOrder/i', (string) $n['availability'] ) ) $n['availability'] = 'https://schema.org/PreOrder';
		foreach ( $n as &$c ) $fix( $c );
	};
	$fix( $data );
	return $data;
}, 1000 );

// ---------- Styl komunikatu na karcie ----------
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return; ?>
<style>.pb-stock.pre { color:#e07a1f; font-weight:600; }</style>
<?php } );

// ---------- Lista produktów: produkt z wariantami nie ma własnego SKU – pokaż kody wariantów (2026-12-07) ----------
add_action( 'manage_product_posts_custom_column', function ( $kol, $id ) {
	if ( 'sku' !== $kol ) return;
	$p = wc_get_product( $id );
	if ( ! $p || ! $p->is_type( 'variable' ) || $p->get_sku() ) return;
	$k = array();
	foreach ( $p->get_children() as $c ) { $v = wc_get_product( $c ); if ( $v && $v->get_sku() ) $k[] = esc_html( $v->get_sku() ) . ( $v->get_meta( '_pb_waga' ) ? ' <small>(' . esc_html( $v->get_meta( '_pb_waga' ) ) . ')</small>' : '' ); }
	if ( $k ) echo '<div style="font-size:12px;line-height:1.5;color:#2b3a42">' . implode( '<br>', $k ) . '</div>';
}, 20, 2 );

// ---------- Edycja produktu: podsumowanie w zwiniętym wierszu wariantu – kod, cena, koszt, marża, stan (2026-12-11) ----------
add_action( 'woocommerce_variation_header', function ( $variation ) {
	$v = wc_get_product( $variation->ID ); if ( ! $v ) return;
	$cena = (float) $v->get_price(); $koszt = method_exists( $v, 'get_cogs_value' ) ? (float) $v->get_cogs_value() : 0;
	$m = ( $cena > 0 && $koszt > 0 ) ? round( 100 * ( 1 - $koszt / $cena ) ) : null;
	echo '<span class="pb-war-info"><b>' . esc_html( $v->get_sku() ?: '—' ) . '</b> · cena ' . ( $cena ? wc_price( $cena ) : '—' )
		. ' · koszt ' . ( $koszt ? wc_price( $koszt ) : '<span style="color:#b11d1d">brak</span>' )
		. ( null !== $m ? ' · marża <b>' . $m . '%</b>' : '' )
		. ' · ' . pbfish_stan_opis( $v ) . '</span>';
} );
add_action( 'admin_head', function () { echo '<style>.pb-war-info{display:inline-block;margin-left:14px;font-size:13px;color:#2b3a42;vertical-align:middle}.pb-war-info .amount{font-weight:600}</style>'; } );


// ---------- „W drodze”: limit zakupu = półka + dostawa (sklep klasyczny i Store API / koszyk blokowy) ----------
add_filter( 'woocommerce_quantity_input_max', function ( $max, $p ) { return ( $p instanceof WC_Product && pbfish_w_drodze( $p ) ) ? pbfish_w_drodze_max( $p ) : $max; }, 20, 2 );
add_filter( 'woocommerce_store_api_product_quantity_maximum', function ( $max, $p ) { return ( $p instanceof WC_Product && pbfish_w_drodze( $p ) ) ? min( (int) $max ?: 9999, pbfish_w_drodze_max( $p ) ) : $max; }, 20, 2 );
add_action( 'woocommerce_check_cart_items', function () {
	if ( ! WC()->cart ) return;
	foreach ( WC()->cart->get_cart() as $ci ) {
		$p = $ci['data'] ?? null;
		if ( $p instanceof WC_Product && pbfish_w_drodze( $p ) && $ci['quantity'] > pbfish_w_drodze_max( $p ) ) {
			wc_add_notice( sprintf( 'Produkt „%s” – dostępne jest jeszcze %d szt. (z półki i z najbliższej dostawy). Zmniejsz ilość w koszyku.', $p->get_name(), pbfish_w_drodze_max( $p ) ), 'error' );
		}
	}
} );
// Panel: lista produktów – informacja „w drodze”


/** Przyjęcie dostawy „w drodze” dla SKU: stan += dostarczone, czyszczenie znaczników (wp eval: pbfish_w_drodze_przyjmij('SKU', ile)). */
function pbfish_w_drodze_przyjmij( $sku, $ile = null ) {
	$p = wc_get_product( wc_get_product_id_by_sku( $sku ) ); if ( ! $p ) return false;
	$ile = null === $ile ? pbfish_w_drodze( $p ) : (int) $ile;
	$n = wc_update_product_stock( $p, $ile, 'increase' );
	$p = wc_get_product( $p->get_id() ); $p->delete_meta_data( '_pb_w_drodze' ); $p->delete_meta_data( '_pb_w_drodze_dni' ); $p->set_backorders( 'no' ); $p->save();
	return $n;
}

// ---------- Maile o stanie a towar „w drodze” (2026-12-15) ----------
// Sprzedaż z dostawy zbija stan do 0 / poniżej zera – WooCommerce wysyłał wtedy „Produktu brak na stanie” / „niski stan” / „zamówienie oczekujące”,
// choć sztuki jadą. Mail idzie dopiero, gdy wyczerpie się półka + dostawa (prawdziwy brak), a „niski stan” – gdy półka + dostawa ≤ progu.
function pbfish_w_drodze_wolne( $p ) { return $p instanceof WC_Product ? (int) $p->get_stock_quantity() + pbfish_w_drodze( $p ) : 0; }
add_filter( 'woocommerce_should_send_no_stock_notification', function ( $wyslij, $id ) {
	$p = wc_get_product( $id );
	return ( $p && pbfish_w_drodze( $p ) && pbfish_w_drodze_wolne( $p ) > 0 ) ? false : $wyslij;
}, 10, 2 );
add_filter( 'woocommerce_should_send_low_stock_notification', function ( $wyslij, $id ) {
	$p = wc_get_product( $id );
	return ( $p && pbfish_w_drodze( $p ) && pbfish_w_drodze_wolne( $p ) > (int) get_option( 'woocommerce_notify_low_stock_amount', 2 ) ) ? false : $wyslij;
}, 10, 2 );
add_filter( 'woocommerce_email_recipient_backorder', function ( $do, $args ) {
	$p = isset( $args['product'] ) && $args['product'] instanceof WC_Product ? $args['product'] : null;
	return ( $p && pbfish_w_drodze( $p ) && pbfish_w_drodze_wolne( $p ) >= 0 ) ? '' : $do; // sprzedaż pokryta dostawą – bez maila
}, 10, 2 );

// ---------- Lista zamówień: 🚚 Przedsprzedaż przy statusie (2026-12-16) ----------
// Pokazuje się, dopóki KTÓRYŚ towar z zamówienia nadal czeka na dostawę (stan liczony na bieżąco): produkt w przedsprzedaży
// (czas wysyłki > 24 h) albo pozycja sprzedana „z dostawy”, a dostawa jeszcze nie przyjęta (w drodze > 0 i stan < 0).
// Po „Towar dojechał” / ustawieniu 24 h oznaczenie znika samo – pracownik widzi, że paczkę można nadać.
function pbfish_zamowienie_czeka( $o ) {
	if ( ! $o instanceof WC_Order || ! $o->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) return array();
	$czeka = array();
	foreach ( $o->get_items() as $it ) {
		$p = $it->get_product();
		if ( ! $p ) continue;
		$dni = (int) pbfish_przed_dni( $p );
		$z_dostawy = $it->get_meta( '_pb_wysylka_dni' ) && pbfish_w_drodze( $p ) > 0 && (int) $p->get_stock_quantity() < 0;
		if ( $dni > 0 || $z_dostawy ) $czeka[] = $it->get_name() . ' ×' . $it->get_quantity();
	}
	return $czeka;
}
function pbfish_lista_przedsprzedaz( $column, $order ) {
	if ( 'order_status' !== $column ) return;
	$o = $order instanceof WC_Order ? $order : wc_get_order( $order );
	$czeka = pbfish_zamowienie_czeka( $o );
	if ( ! $czeka ) return;
	echo '<div class="pb-l-przed" title="' . esc_attr( "Czeka na dostawę:\n" . implode( "\n", $czeka ) ) . '">🚚 Przedsprzedaż</div>';
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'pbfish_lista_przedsprzedaz', 20, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'pbfish_lista_przedsprzedaz', 20, 2 );
add_action( 'admin_head', function () {
	echo '<style>.pb-l-przed{display:inline-block;margin-top:5px;padding:2px 8px;border-radius:4px;background:#fff3e0;color:#b45309;border:1px solid #e07a1f;font-weight:600;font-size:12px;white-space:nowrap;cursor:help}</style>';
} );
