<?php
/**
 * Panel: WooCommerce → Szybkie zamówienie - ręczne wprowadzanie zamówień (telefon, OLX, Facebook…).
 * Tworzy zwykłe zamówienie WooCommerce i od razu zdejmuje towar ze stanu magazynowego
 * (wc_reduce_stock_levels - te same stany widzi sklep i feed dla Allegro).
 */

function pbfish_zam_pozycje() {
	$out = array();
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) ) as $p ) {
		$poz = $p->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $p->get_children() ) ) : array( $p );
		foreach ( $poz as $i ) {
			if ( ! $i->get_sku() ) continue;
			$nazwa = preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0] . ( $i->is_type( 'variation' ) ? ' ' . $i->get_meta( '_pb_waga' ) : '' );
			$out[ $i->get_sku() ] = array( 'id' => $i->get_id(), 'nazwa' => $nazwa, 'cena' => (float) wc_get_price_including_tax( $i ), 'stan' => $i->get_manage_stock() ? (int) $i->get_stock_quantity() : null );
		}
	}
	ksort( $out, SORT_NATURAL );
	return $out;
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Szybkie zamówienie', 'Szybkie zamówienie', 'manage_woocommerce', 'pb-szybkie-zamowienie', 'pbfish_zam_strona', 2 );
}, 60 );

function pbfish_zam_strona() {
	$poz = pbfish_zam_pozycje();
	$bledy = array();

	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && check_admin_referer( 'pb_zam' ) ) {
		$d = wp_unslash( $_POST );
		$linie = array();
		foreach ( (array) ( $d['sku'] ?? array() ) as $k => $sku ) {
			$sku = strtoupper( trim( preg_replace( '/\s.*$/', '', (string) $sku ) ) ); // z podpowiedzi „KOD — nazwa” bierzemy sam kod
			$ile = max( 0, (int) ( $d['ile'][ $k ] ?? 0 ) );
			if ( $sku === '' || ! $ile ) continue;
			if ( ! isset( $poz[ $sku ] ) ) { $bledy[] = "Nie ma produktu o kodzie $sku."; continue; }
			$cena = trim( (string) ( $d['cena'][ $k ] ?? '' ) );
			$linie[] = array( 'sku' => $sku, 'ile' => $ile, 'cena' => $cena === '' ? null : (float) str_replace( ',', '.', $cena ) );
			$st = $poz[ $sku ]['stan'];
			if ( $st !== null && $ile > $st && empty( $d['mimo_stanu'] ) ) $bledy[] = "$sku: zamawiasz $ile szt., a na stanie jest $st. Zaznacz „zapisz mimo braku”, jeśli to świadome.";
		}
		if ( ! $linie ) $bledy[] = 'Dodaj co najmniej jeden produkt.';
		if ( trim( $d['nazwisko'] ?? '' ) === '' ) $bledy[] = 'Podaj imię i nazwisko klienta.';
		$dost_w = $d['dostawa'] ?? '';
		if ( in_array( $dost_w, array( 'kurier', 'pobranie' ), true ) && ( trim( $d['ulica'] ?? '' ) === '' || trim( $d['kod'] ?? '' ) === '' || trim( $d['miasto'] ?? '' ) === '' ) ) $bledy[] = 'Kurier: podaj pełny adres dostawy (ulica, kod pocztowy, miasto).';
		if ( $dost_w === 'paczkomat' && trim( $d['paczkomat'] ?? '' ) === '' ) $bledy[] = 'Paczkomat: podaj kod paczkomatu.';
		if ( in_array( $dost_w, array( 'pobranie', 'kurier', 'paczkomat' ), true ) && trim( $d['tel'] ?? '' ) === '' ) $bledy[] = 'Do wysyłki InPost potrzebny jest telefon klienta.';

		if ( ! $bledy ) {
			$order = wc_create_order( array( 'created_via' => 'pb-reczne' ) );
			foreach ( $linie as $l ) {
				$prod = wc_get_product( $poz[ $l['sku'] ]['id'] );
				$args = array();
				if ( $l['cena'] !== null ) { // cena brutto podana ręcznie (np. negocjowana) - przeliczamy na netto pozycji
					$netto = wc_get_price_excluding_tax( $prod, array( 'price' => $l['cena'], 'qty' => $l['ile'] ) );
					$args  = array( 'subtotal' => $netto, 'total' => $netto );
				}
				$order->add_product( $prod, $l['ile'], $args );
			}
			$imie = explode( ' ', trim( $d['nazwisko'] ), 2 );
			$adres = array(
				'first_name' => $imie[0], 'last_name' => $imie[1] ?? '', 'phone' => sanitize_text_field( $d['tel'] ?? '' ), 'email' => sanitize_email( $d['email'] ?? '' ),
				'address_1' => sanitize_text_field( $d['ulica'] ?? '' ), 'postcode' => sanitize_text_field( $d['kod'] ?? '' ), 'city' => sanitize_text_field( $d['miasto'] ?? '' ), 'country' => 'PL',
			);
			$order->set_address( $adres, 'billing' );
			$order->set_address( $adres, 'shipping' );

			$DOSTAWY = array( 'paczkomat' => 'InPost Paczkomat 24/7', 'kurier' => 'Kurier InPost', 'pobranie' => 'Kurier InPost – za pobraniem', 'odbior' => 'Odbiór osobisty', 'olx' => 'Przesyłka OLX / inna' );
			$dost = $d['dostawa'] ?? 'odbior';
			$koszt = (float) str_replace( ',', '.', (string) ( $d['koszt'] ?? '0' ) );
			$sh = new WC_Order_Item_Shipping();
			$sh->set_method_title( $DOSTAWY[ $dost ] ?? 'Dostawa' );
			// Paczkomat/Kurier/Pobranie = prawdziwe metody sklepu (Apaczka rozpoznaje po nich usługę InPost i pokazuje „Wyślij paczkę”)
			$ids_wys = get_option( 'pbfish_shipping_ids', array() );
			if ( isset( $ids_wys[ $dost ] ) ) { $sh->set_method_id( 'flat_rate' ); $sh->set_instance_id( (int) $ids_wys[ $dost ] ); }
			else $sh->set_method_id( 'pb_reczna' );
			$sh->set_total( $koszt > 0 ? round( $koszt / 1.23, 4 ) : 0 );
			$order->add_item( $sh );
			if ( ! empty( $d['paczkomat'] ) ) pbfish_zam_paczkomat( $order, sanitize_text_field( $d['paczkomat'] ) );

			$PLATNOSCI = array( 'przelew' => 'Przelew tradycyjny', 'pobranie' => 'Za pobraniem', 'gotowka' => 'Gotówka', 'blik' => 'BLIK', 'olx' => 'Płatność OLX / Allegro' );
			$pl = $d['platnosc'] ?? 'przelew';
			$order->set_payment_method( $pl === 'pobranie' ? 'cod' : ( $pl === 'przelew' ? 'bacs' : 'other' ) );
			$order->set_payment_method_title( $PLATNOSCI[ $pl ] ?? 'Inna' );

			$zrodlo = sanitize_text_field( $d['zrodlo'] ?? 'telefon' );
			$order->update_meta_data( '_pb_zrodlo', $zrodlo );
			if ( trim( $d['notatka'] ?? '' ) !== '' ) $order->set_customer_note( sanitize_textarea_field( $d['notatka'] ) );
			$order->calculate_totals( true );
			$order->add_order_note( 'Zamówienie wprowadzone ręcznie (źródło: ' . $zrodlo . ') przez ' . wp_get_current_user()->display_name . '.' );
			$status = in_array( $d['status'] ?? '', array( 'processing', 'completed', 'on-hold' ), true ) ? $d['status'] : ( $pl === 'przelew' ? 'on-hold' : 'processing' );
			$order->set_status( $status );
			$order->save();
			if ( isset( $ids_wys[ $dost ] ) ) pbfish_zam_apaczka( $order->get_id() ); // ramka „Wyślij paczkę” także dla kuriera/pobrania
			wc_reduce_stock_levels( $order->get_id() ); // zdjęcie ze stanu (raz - WooCommerce zapisuje, że już zdjęto)
			$url = $order->get_edit_order_url();
			echo '<div class="notice notice-success"><p><b>Zapisano zamówienie #' . $order->get_order_number() . '</b> (' . wc_price( $order->get_total() ) . '). Stan magazynowy zmniejszony. <a href="' . esc_url( $url ) . '">Otwórz zamówienie</a></p></div>';
			$poz = pbfish_zam_pozycje(); // odśwież stany w podpowiedziach
			$_POST = array();
		}
	}
	foreach ( $bledy as $b ) echo '<div class="notice notice-error"><p>' . esc_html( $b ) . '</p></div>';
	$v = function ( $k, $i = null ) { $x = $_POST[ $k ] ?? ''; if ( $i !== null ) $x = $x[ $i ] ?? ''; return esc_attr( wp_unslash( (string) $x ) ); };
	?>
	<div class="wrap pb-zam"><h1>Szybkie zamówienie</h1>
	<p>Zamówienie z telefonu, OLX lub Facebooka. Po zapisaniu towar od razu schodzi ze stanu (także w feedzie dla Allegro).</p>
	<form method="post"><?php wp_nonce_field( 'pb_zam' ); ?>
	<datalist id="pb-sku"><?php foreach ( $poz as $sku => $x ) echo '<option value="' . esc_attr( $sku ) . ' — ' . esc_attr( $x['nazwa'] ) . ' — ' . esc_attr( wc_format_localized_price( $x['cena'] ) ) . ' zł — stan: ' . ( $x['stan'] === null ? '-' : (int) $x['stan'] ) . '">'; ?></datalist>
	<h2>Produkty</h2>
	<table class="widefat pb-linie"><thead><tr><th>Kod lub nazwa (zacznij pisać)</th><th style="width:90px">Ilość</th><th style="width:150px">Cena brutto / szt.<br><small>puste = cena ze sklepu</small></th></tr></thead><tbody>
	<?php for ( $i = 0; $i < 6; $i++ ) : ?>
		<tr><td><input name="sku[]" list="pb-sku" class="large-text" value="<?php echo $v( 'sku', $i ); ?>" placeholder="<?php echo $i ? '' : 'np. BZ-4492NA albo Ice Loke'; ?>"></td>
		<td><input name="ile[]" type="number" min="0" value="<?php echo $v( 'ile', $i ) ?: ( $i ? '' : 1 ); ?>" style="width:80px"></td>
		<td><input name="cena[]" inputmode="decimal" value="<?php echo $v( 'cena', $i ); ?>" style="width:120px"></td></tr>
	<?php endfor; ?>
	</tbody></table>
	<p><label><input type="checkbox" name="mimo_stanu" value="1"> zapisz mimo braku na stanie</label></p>
	<div class="pb-kol"><div>
	<h2>Klient</h2>
	<p><label>Źródło<br><select name="zrodlo"><?php foreach ( array( 'telefon' => 'Telefon', 'OLX' => 'OLX', 'Facebook' => 'Facebook / Messenger', 'Allegro' => 'Allegro (ręcznie)', 'osobiście' => 'Osobiście', 'inne' => 'Inne' ) as $k => $l ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $v( 'zrodlo' ), $k, false ) . '>' . esc_html( $l ) . '</option>'; ?></select></label></p>
	<p><label>Imię i nazwisko *<br><input name="nazwisko" class="regular-text" value="<?php echo $v( 'nazwisko' ); ?>" required></label></p>
	<p><label>Telefon<br><input name="tel" class="regular-text" value="<?php echo $v( 'tel' ); ?>"></label></p>
	<p><label>E-mail<br><input name="email" type="email" class="regular-text" value="<?php echo $v( 'email' ); ?>"></label></p>
	</div><div>
	<h2>Dostawa i płatność</h2>
	<p><label>Dostawa<br><select name="dostawa"><?php foreach ( array( 'paczkomat' => 'InPost Paczkomat', 'kurier' => 'Kurier InPost', 'pobranie' => 'Kurier za pobraniem', 'odbior' => 'Odbiór osobisty', 'olx' => 'Przesyłka OLX / inna' ) as $k => $l ) echo '<option value="' . $k . '"' . selected( $v( 'dostawa' ), $k, false ) . '>' . $l . '</option>'; ?></select></label></p>
	<div class="pb-pole pb-dla-paczkomat"><p><label>Kod paczkomatu *<br><input name="paczkomat" style="width:140px" value="<?php echo $v( 'paczkomat' ); ?>" placeholder="np. RYN01M"></label></p></div>
	<div class="pb-pole pb-dla-adres"><p><b>Adres dostawy *</b></p>
	<p><label>Ulica i numer<br><input name="ulica" class="regular-text" value="<?php echo $v( 'ulica' ); ?>"></label></p>
	<p><label>Kod pocztowy<br><input name="kod" style="width:110px" value="<?php echo $v( 'kod' ); ?>" placeholder="00-000"></label> <label>Miasto<br><input name="miasto" value="<?php echo $v( 'miasto' ); ?>"></label></p></div>
	<p><label>Koszt dostawy brutto (zł)<br><input name="koszt" inputmode="decimal" style="width:110px" value="<?php echo $v( 'koszt' ) ?: '0'; ?>"></label></p>
	<p><label>Płatność<br><select name="platnosc"><?php foreach ( array( 'przelew' => 'Przelew tradycyjny', 'blik' => 'BLIK', 'pobranie' => 'Za pobraniem', 'gotowka' => 'Gotówka', 'olx' => 'Płatność OLX / Allegro' ) as $k => $l ) echo '<option value="' . $k . '"' . selected( $v( 'platnosc' ), $k, false ) . '>' . $l . '</option>'; ?></select></label></p>
	<p><label>Status<br><select name="status"><option value="on-hold">Nowe – czeka na płatność</option><option value="processing">Do realizacji (opłacone lub pobranie – do wysłania)</option><option value="completed">Wysłane / zrealizowane (już wydane)</option></select></label></p>
	<p><label>Notatka<br><textarea name="notatka" rows="3" class="large-text"><?php echo esc_textarea( wp_unslash( $_POST['notatka'] ?? '' ) ); ?></textarea></label></p>
	</div></div>
	<p><button class="button button-primary button-hero">Zapisz zamówienie i zdejmij ze stanu</button></p>
	</form>
	<script>
	(function(){ var s=document.querySelector('select[name=dostawa]');
		function pokaz(){ var w=s.value;
			document.querySelectorAll('.pb-dla-paczkomat').forEach(function(e){ e.hidden = w!=='paczkomat'; });
			document.querySelectorAll('.pb-dla-adres').forEach(function(e){ e.hidden = !(w==='kurier'||w==='pobranie'||w==='olx'); });
			var pl=document.querySelector('select[name=platnosc]'); if (w==='pobranie') pl.value='pobranie'; ustawStatus();
			var k=document.querySelector('input[name=koszt]'); if (k.dataset.reczny!=='1') k.value = {paczkomat:'15',kurier:'17',pobranie:'20',odbior:'0',olx:'0'}[w];
		}
		// status domyślny wg płatności: przelew = Nowe (czeka na wpłatę), pobranie/gotówka/BLIK/OLX = Do realizacji
		function ustawStatus(){ var st=document.querySelector('select[name=status]'); if (st.dataset.reczny==='1') return; st.value = document.querySelector('select[name=platnosc]').value==='przelew' ? 'on-hold' : 'processing'; }
		document.querySelector('select[name=status]').addEventListener('change', function(){ this.dataset.reczny='1'; });
		document.querySelector('select[name=platnosc]').addEventListener('change', ustawStatus);
		document.querySelector('input[name=koszt]').addEventListener('input', function(){ this.dataset.reczny='1'; });
		s.addEventListener('change', pokaz); pokaz();
	})();
	</script>
	<style>.pb-kol{display:flex;gap:40px;flex-wrap:wrap}.pb-kol>div{flex:1;min-width:300px}.pb-linie td,.pb-linie th{padding:6px 8px}.pb-zam h2{margin-top:22px}</style>
	</div>
	<?php
}

// ===== Nazwy statusów zamówień dla obsługi sklepu =====
// Wbudowane statusy WooCommerce (logika stanów, maili i płatności bez zmian), tylko czytelne nazwy:
// on-hold = nowe, czeka na płatność (przelew); processing = do realizacji (opłacone / pobranie); completed = wysłane.
function pbfish_nazwy_statusow() {
	return array( 'wc-on-hold' => 'Nowe – czeka na płatność', 'wc-processing' => 'Do realizacji', 'wc-completed' => 'Wysłane / zrealizowane' );
}
add_filter( 'wc_order_statuses', function ( $st ) {
	foreach ( pbfish_nazwy_statusow() as $k => $n ) if ( isset( $st[ $k ] ) ) $st[ $k ] = $n;
	return $st;
} );
add_filter( 'woocommerce_register_shop_order_post_statuses', function ( $st ) {
	foreach ( pbfish_nazwy_statusow() as $k => $n ) if ( isset( $st[ $k ] ) ) { $st[ $k ]['label'] = $n; $st[ $k ]['label_count'] = _n_noop( $n . ' <span class="count">(%s)</span>', $n . ' <span class="count">(%s)</span>' ); }
	return $st;
} );
// Akcje masowe na liście zamówień
foreach ( array( 'bulk_actions-edit-shop_order', 'bulk_actions-woocommerce_page_wc-orders' ) as $hook ) {
	add_filter( $hook, function ( $a ) {
		if ( isset( $a['mark_processing'] ) ) $a['mark_processing'] = 'Zmień status na: Do realizacji';
		if ( isset( $a['mark_on-hold'] ) )    $a['mark_on-hold']    = 'Zmień status na: Nowe – czeka na płatność';
		if ( isset( $a['mark_completed'] ) )  $a['mark_completed']  = 'Zmień status na: Wysłane / zrealizowane';
		return $a;
	}, 99 );
}

// Kod Paczkomatu w formacie, którego używa Apaczka (meta apaczka_delivery_point - jak przy wyborze na mapie w koszyku).
function pbfish_zam_paczkomat( $order, $kod ) {
	$kod = strtoupper( trim( $kod ) );
	$order->update_meta_data( '_pb_paczkomat', $kod );
	$order->update_meta_data( 'apaczka_delivery_point', array(
		'apm_access_point_id' => $kod, 'apm_supplier' => 'INPOST', 'apm_name' => 'Paczkomat ' . $kod, 'apm_foreign_access_point_id' => $kod,
		'apm_street' => '', 'apm_city' => '', 'apm_postal_code' => '', 'apm_country_code' => 'PL',
	) );
}

// ===== Zamówienie w panelu: ramka „Do kasy fiskalnej – ceny brutto” (WooCommerce pokazuje pozycje netto) =====
function pbfish_zam_brutto_html( $order ) {
	$m = $order->get_meta( 'alsendo_connect_wc_order' );
	$edycja = ! $order->has_status( array( 'completed', 'cancelled', 'refunded', 'failed' ) ) && empty( $m['package_send'] ) && ! $order->get_meta( '_pb_nr_nadania' );
	$nonce  = wp_create_nonce( 'pb_cena_' . $order->get_id() );
	$h = '<table class="pb-brutto"><thead><tr><th colspan="2">Co wysłać</th><th>Ilość</th><th>Cena brutto / szt.</th><th>Wartość brutto</th></tr></thead><tbody>';
	foreach ( $order->get_items() as $it ) {
		$p = $it->get_product(); $ile = max( 1, (int) $it->get_quantity() );
		$wart = (float) $it->get_total() + (float) $it->get_total_tax();
		$img  = $p ? $p->get_image( array( 72, 72 ) ) : '';
		$war  = $p && $p->is_type( 'variation' ) ? ' <span class="pb-b-war">' . esc_html( $p->get_meta( '_pb_waga' ) ) . '</span>' : '';
		$h .= '<tr><td class="pb-b-img">' . $img . '</td><td><div class="pb-b-nazwa">' . esc_html( preg_split( '/\s+[–-]\s+/u', $it->get_name(), 2 )[0] ) . $war . '</div>'
			. ( $p && $p->get_sku() ? '<div class="pb-b-kod">kod: ' . esc_html( $p->get_sku() ) . '</div>' : '' ) . '</td>'
			. '<td><span class="pb-b-ile">' . $ile . ' szt.</span></td><td class="pb-b-cena">' . wc_price( $wart / $ile )
				. ( $edycja ? '<div class="pb-b-zm"><a href="#" class="pb-b-zm-l">zmień cenę</a> · <a href="#" class="pb-b-zam" data-item="' . (int) $it->get_id() . '" data-nazwa="' . esc_attr( preg_split( '/\s+[–-]\s+/u', $it->get_name(), 2 )[0] ) . '">zamień</a> · <a href="#" class="pb-b-usun" data-item="' . (int) $it->get_id() . '">usuń</a><span class="pb-b-zm-f" hidden><input type="text" inputmode="decimal" value="' . esc_attr( wc_format_localized_decimal( round( $wart / $ile, 2 ) ) ) . '"> zł <button type="button" class="button button-small pb-b-zm-z" data-item="' . (int) $it->get_id() . '" data-order="' . (int) $order->get_id() . '" data-nonce="' . esc_attr( $nonce ) . '">Zapisz</button></span></div>' : '' ) . '</td><td class="pb-b-cena"><b>' . wc_price( $wart ) . '</b></td></tr>';
	}
	foreach ( $order->get_items( 'shipping' ) as $s ) {
		$v = (float) $s->get_total() + (float) $s->get_total_tax();
		$pk = $order->get_meta( '_pb_paczkomat' ) ?: ( $order->get_meta( 'apaczka_delivery_point' )['apm_foreign_access_point_id'] ?? '' );
		$h .= '<tr class="pb-b-dod"><td></td><td>Dostawa: <b>' . esc_html( $s->get_method_title() ) . '</b>' . ( $pk ? ' – Paczkomat <b>' . esc_html( $pk ) . '</b>' : '' ) . '</td><td></td><td></td><td class="pb-b-cena">' . wc_price( $v ) . '</td></tr>';
	}
	foreach ( $order->get_items( 'fee' ) as $f ) {
		$v = (float) $f->get_total() + (float) $f->get_total_tax();
		$h .= '<tr class="pb-b-dod"><td></td><td>' . esc_html( $f->get_name() ) . '</td><td></td><td></td><td class="pb-b-cena">' . wc_price( $v ) . '</td></tr>';
	}
	$rabat = (float) $order->get_discount_total() + (float) $order->get_discount_tax();
	if ( $rabat > 0 ) $h .= '<tr class="pb-b-dod"><td></td><td>Rabat</td><td></td><td></td><td class="pb-b-cena">−' . wc_price( $rabat ) . '</td></tr>';
	if ( $edycja ) {
		$h .= '<tr class="pb-b-dodaj"><td></td><td colspan="4"><a href="#" class="pb-b-dodaj-l">+ dodaj produkt</a>'
			. '<div class="pb-b-dodaj-f" hidden data-order="' . (int) $order->get_id() . '" data-nonce="' . esc_attr( $nonce ) . '"><div class="pb-b-dodaj-t"></div>'
			. '<input type="text" class="pb-b-dodaj-p" list="pb-b-sku" placeholder="Kod lub nazwa produktu…"> <input type="number" class="pb-b-dodaj-q" value="1" min="1" style="width:60px"> szt. '
			. '<button type="button" class="button button-primary button-small pb-b-dodaj-z">Dodaj</button> <a href="#" class="pb-b-dodaj-x">anuluj</a></div></td></tr>';
	}
	$h .= '</tbody><tfoot><tr><th colspan="4">RAZEM DO ZAPŁATY (brutto) · ' . esc_html( $order->get_payment_method_title() ) . ( function_exists( 'pbfish_dokument' ) ? ' · <span class="pb-b-dok">' . esc_html( pbfish_dokument( $order ) ) . '</span>' : '' ) . '</th><th class="pb-b-cena">' . wc_price( $order->get_total() ) . '</th></tr></tfoot></table>';
	if ( $edycja ) {
		$h .= '<datalist id="pb-b-sku">';
		foreach ( pbfish_zam_pozycje() as $sku => $x ) $h .= '<option value="' . esc_attr( $sku . ' — ' . $x['nazwa'] . ' — ' . wc_format_localized_price( $x['cena'] ) . ' zł — stan: ' . ( null === $x['stan'] ? '-' : (int) $x['stan'] ) ) . '">';
		$h .= '</datalist>';
	}
	return $h;
}
add_action( 'add_meta_boxes', function () {
	foreach ( array( 'shop_order', 'woocommerce_page_wc-orders' ) as $ekran ) {
		add_meta_box( 'pb-brutto', 'Do kasy fiskalnej – ceny brutto', function ( $obj ) {
			$o = $obj instanceof WC_Order ? $obj : wc_get_order( $obj->ID );
			if ( $o ) echo pbfish_zam_brutto_html( $o );
		}, $ekran, 'normal', 'high' );
	}
} );
add_action( 'admin_head', function () { ?>
<style>
#pb-brutto .inside { padding:0 12px 12px; }
#pb-brutto .pb-brutto { width:100%; border-collapse:collapse; }
#pb-brutto .pb-brutto th, #pb-brutto .pb-brutto td { padding:10px; border-bottom:1px solid #e3e9ee; text-align:left; vertical-align:middle; }
#pb-brutto thead th { font-size:12px; text-transform:uppercase; letter-spacing:.5px; color:#646970; }
#pb-brutto .pb-b-img { width:76px; } #pb-brutto .pb-b-img img { width:72px; height:72px; object-fit:contain; background:#f3f6f8; border-radius:6px; display:block; }
#pb-brutto .pb-b-nazwa { font-size:16px; font-weight:700; color:#13303d; line-height:1.3; }
#pb-brutto .pb-b-war { display:inline-block; margin-left:6px; padding:1px 8px; background:#e07a1f; color:#fff; border-radius:4px; font-size:14px; }
#pb-brutto .pb-b-kod { font-size:12px; color:#646970; margin-top:3px; }
#pb-brutto .pb-b-ile { display:inline-block; min-width:64px; text-align:center; padding:8px 10px; background:#0b4f6c; color:#fff; border-radius:6px; font-size:18px; font-weight:700; }
#pb-brutto .pb-brutto .pb-b-cena { font-size:16px; text-align:right; white-space:nowrap; }
#pb-brutto th:nth-child(n+3) { text-align:right; } #pb-brutto thead th:nth-child(2) { text-align:center; }
#pb-brutto .pb-b-dod td { font-size:14px; color:#3c434a; }
#pb-brutto tfoot th { font-size:17px; background:#f4f7f9; color:#13303d; }
#pb-brutto .pb-b-dok { color:#e07a1f; }
#woocommerce-order-items.closed .hndle { color:#8a6d3b; }
</style>
<?php } );
// Ramka brutto na samej górze, a sekcja pozycji WooCommerce (ceny NETTO) zwinięta, żeby pracownik nie nabił netto na kasę.
// Rozwija się kliknięciem (edycja zamówienia). Nowe, puste zamówienie zostaje rozwinięte (trzeba dodać produkty).
add_action( 'admin_footer', function () {
	$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $ekran || ! in_array( $ekran->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) return; ?>
<script>
jQuery( function ( $ ) {
	var pb = $( '#pb-brutto' ), poz = $( '#woocommerce-order-items' );
	if ( ! pb.length || ! poz.length ) return;
	poz.before( pb );
	if ( pb.find( 'tbody tr' ).length ) {
		poz.addClass( 'closed' );
		poz.find( '.hndle' ).first().text( 'Pozycje zamówienia – ceny NETTO (tylko do edycji, NIE do kasy) – kliknij, aby rozwinąć' );
	}
} );
</script>
<?php } );

/* ---------- Numer nadania przy wysyłce poza Apaczką (ręcznie) ----------
 * Ramka w bocznej kolumnie zamówienia: przewoźnik + numer. Zapisany numer trafia do maila „Zamówienie zrealizowane”
 * (status „Wysłane / zrealizowane”) i do szczegółów zamówienia na koncie klienta, z linkiem do śledzenia. */
function pbfish_przewoznicy() {
	return array(
		'inpost'  => array( 'InPost', 'https://inpost.pl/sledzenie-przesylek?number=' ),
		'dpd'     => array( 'DPD', 'https://tracktrace.dpd.com.pl/parcelDetails?typ=1&p1=' ),
		'poczta'  => array( 'Poczta Polska', 'https://emonitoring.poczta-polska.pl/?numer=' ),
		'orlen'   => array( 'ORLEN Paczka', 'https://www.orlenpaczka.pl/sledz-paczke/?numer=' ),
		'dhl'     => array( 'DHL', 'https://www.dhl.com/pl-pl/home/sledzenie.html?tracking-id=' ),
		'gls'     => array( 'GLS', 'https://gls-group.com/PL/pl/sledzenie-paczek?match=' ),
		'inny'    => array( 'Inny przewoźnik', '' ),
	);
}
function pbfish_nadanie_html( $order, $email = false ) {
	$nr = trim( (string) $order->get_meta( '_pb_nr_nadania' ) );
	if ( '' === $nr ) return '';
	$p = pbfish_przewoznicy()[ $order->get_meta( '_pb_przewoznik' ) ] ?? pbfish_przewoznicy()['inny'];
	$link = $p[1] ? ' <a href="' . esc_url( $p[1] . rawurlencode( $nr ) ) . '">Śledź przesyłkę</a>' : '';
	$styl = $email ? ' style="margin:0 0 16px;padding:12px;border:1px solid #e3e9ee;background:#f4f7f9"' : ' class="pb-nadanie"';
	return '<p' . $styl . '><strong>Przesyłka nadana: ' . esc_html( $p[0] ) . '</strong><br>Numer przesyłki: <strong>' . esc_html( $nr ) . '</strong>' . $link . '</p>';
}
add_action( 'add_meta_boxes', function () {
	foreach ( array( 'shop_order', 'woocommerce_page_wc-orders' ) as $ekran ) {
		add_meta_box( 'pb-nadanie', 'Numer nadania (wysyłka poza Apaczką)', function ( $obj ) {
			$o = $obj instanceof WC_Order ? $obj : wc_get_order( $obj->ID );
			if ( ! $o ) return;
			$wyb = $o->get_meta( '_pb_przewoznik' ) ?: 'inpost';
			echo '<p><label>Przewoźnik<br><select name="pb_przewoznik" style="width:100%">';
			foreach ( pbfish_przewoznicy() as $k => $p ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $wyb, $k, false ) . '>' . esc_html( $p[0] ) . '</option>';
			echo '</select></label></p><p><label>Numer nadania<br><input type="text" name="pb_nr_nadania" style="width:100%" value="' . esc_attr( $o->get_meta( '_pb_nr_nadania' ) ) . '"></label></p>';
			echo '<p class="description">Wpisz numer, ustaw status „Wysłane / zrealizowane” i kliknij Aktualizuj – klient dostanie e-mail z numerem i linkiem do śledzenia.</p>';
			wp_nonce_field( 'pb_nadanie', 'pb_nadanie_nonce' );
		}, $ekran, 'side', 'high' );
	}
} );
add_action( 'woocommerce_process_shop_order_meta', function ( $id ) {
	if ( ! isset( $_POST['pb_nadanie_nonce'] ) || ! wp_verify_nonce( $_POST['pb_nadanie_nonce'], 'pb_nadanie' ) ) return;
	$o = wc_get_order( $id ); if ( ! $o ) return;
	$nr  = sanitize_text_field( wp_unslash( $_POST['pb_nr_nadania'] ?? '' ) );
	$prz = sanitize_key( $_POST['pb_przewoznik'] ?? 'inny' );
	if ( $nr !== $o->get_meta( '_pb_nr_nadania' ) && '' !== $nr ) $o->add_order_note( 'Numer nadania: ' . ( pbfish_przewoznicy()[ $prz ][0] ?? $prz ) . ' ' . $nr );
	$o->update_meta_data( '_pb_nr_nadania', $nr );
	$o->update_meta_data( '_pb_przewoznik', isset( pbfish_przewoznicy()[ $prz ] ) ? $prz : 'inny' );
	$o->save();
}, 5 ); // przed zmianą statusu (priorytet 40+), żeby mail „zrealizowane” miał już numer
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain, $email ) {
	if ( $sent_to_admin || ! $email || 'customer_completed_order' !== $email->id ) return;
	$h = pbfish_nadanie_html( $order, true );
	if ( $h ) echo $plain ? wp_strip_all_tags( str_replace( '<br>', "\n", $h ) ) . "\n\n" : $h;
}, 10, 4 );
add_action( 'woocommerce_order_details_before_order_table', function ( $order ) { echo pbfish_nadanie_html( $order ); } );

// Dane przesyłki dla Apaczki (meta alsendo_connect_wc_order: odbiorca + paczka) - te same, które wtyczka zapisuje przy
// zamówieniu ze sklepu. Bez nich Apaczka nie pokazuje ramki „Wyślij paczkę” (kurier/pobranie z szybkiego zamówienia).
function pbfish_zam_apaczka( $order_id ) {
	if ( ! function_exists( 'alsendo_connect' ) ) return;
	$m = alsendo_connect()->shipping_methods['alsendo_connect'] ?? null;
	if ( $m && method_exists( $m, 'woocommerce_checkout_update_order_meta' ) ) $m->woocommerce_checkout_update_order_meta( $order_id );
	pbfish_apaczka_wymiary_fix( $order_id );
}
// Wymiary paczki w danych Apaczki wg produktów (wędki 50x8x8 / 80x8x8) – poza ekranem zamówienia wtyczka zapisuje 20x10x10.
function pbfish_apaczka_wymiary_fix( $order_id ) {
	$o = wc_get_order( $order_id ); $d = $o ? $o->get_meta( 'alsendo_connect_wc_order' ) : null;
	if ( is_array( $d ) && function_exists( 'pbfish_paczka_dla_produktow' ) ) {
		$w = pbfish_paczka_dla_produktow( array_map( fn( $it ) => $it->get_product_id(), array_values( $o->get_items() ) ) );
		if ( $w ) { list( $d['package_properties']['package_length'], $d['package_properties']['package_width'], $d['package_properties']['package_height'] ) = array_map( 'intval', explode( 'x', $w ) ); $o->update_meta_data( 'alsendo_connect_wc_order', $d ); $o->save(); }
	}
}

/* ---------- Zmiana sposobu dostawy w istniejącym zamówieniu (boczna ramka) ----------
 * WooCommerce nie pozwala edytować pozycji zamówienia „Do realizacji”, a przy zmianie Paczkomat → kurier zostaje stary
 * punkt i dane Apaczki. Ramka zmienia metodę (prawdziwe metody sklepu – Apaczka rozpoznaje usługę), koszt brutto,
 * punkt Paczkomatu, adres wysyłki (z danych płatnika, gdy był Paczkomat), płatność przy pobraniu i dane przesyłki Apaczki. */
function pbfish_dostawa_obecna( $o ) {
	$ids = array_flip( array_map( 'intval', (array) get_option( 'pbfish_shipping_ids', array() ) ) );
	foreach ( $o->get_items( 'shipping' ) as $s ) {
		if ( 'flat_rate' === $s->get_method_id() && isset( $ids[ (int) $s->get_instance_id() ] ) ) return array( $ids[ (int) $s->get_instance_id() ], $s );
		return array( 'odbior', $s );
	}
	return array( '', null );
}
// Ramka w sekcji danych zamówienia, pod adresem wysyłki (kolumna „Wysyłka”) – na górze strony, przy formie dostawy.
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $o ) {
	if ( ! $o || ! $o->get_id() ) return;
	list( $akt, $s ) = pbfish_dostawa_obecna( $o );
	$koszt = $s ? (float) $s->get_total() + (float) $s->get_total_tax() : 0;
	$pk = $o->get_meta( '_pb_paczkomat' ) ?: ( $o->get_meta( 'apaczka_delivery_point' )['apm_foreign_access_point_id'] ?? '' );
	$opcje = array( '' => '– bez zmian –', 'paczkomat' => 'InPost Paczkomat', 'kurier' => 'Kurier InPost', 'pobranie' => 'Kurier InPost – za pobraniem', 'odbior' => 'Odbiór osobisty' );
	echo '<div class="pb-dostawa"><div class="pb-dost-teraz">Forma dostawy: <b>' . esc_html( $s ? $s->get_method_title() : 'brak' ) . '</b>' . ( $pk && 'paczkomat' === $akt ? ' – <b>' . esc_html( $pk ) . '</b>' : '' ) . ' · ' . wc_price( $koszt ) . '</div>';
	echo '<label>Zmień na:<select name="pb_dost_nowa">';
	foreach ( $opcje as $k => $t ) echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $t ) . '</option>';
	echo '</select></label>';
	echo '<label class="pb-dost-pk">Kod Paczkomatu:<input type="text" name="pb_dost_pk" placeholder="np. WAW469M" value="' . esc_attr( $pk ) . '"></label>';
	echo '<label>Koszt dostawy brutto (zł):<input type="text" name="pb_dost_koszt" value="' . esc_attr( wc_format_localized_decimal( $koszt ) ) . '"></label>';
	echo '<p class="description">Wybierz i kliknij <b>Aktualizuj</b>. Z Paczkomatu na kuriera: adres wysyłki = adres płatnika. Pobranie ustawia płatność „Za pobraniem”. Opłacone przelewem – zostaw stary koszt.</p>';
	wp_nonce_field( 'pb_dostawa', 'pb_dostawa_nonce' );
	echo '</div>';
} );
add_action( 'admin_head', function () { ?>
<style>
.pb-dostawa { clear:both; margin:12px 0 0; padding:10px 12px; border:2px solid #e07a1f; border-radius:6px; background:#fff8f1; }
.pb-dostawa .pb-dost-teraz { font-size:14px; margin-bottom:8px; }
.pb-dostawa label { display:block; margin:6px 0; font-weight:600; }
.pb-dostawa select, .pb-dostawa input[type=text] { display:block; width:100%; margin-top:2px; font-weight:400; }
.pb-dostawa .pb-dost-pk { display:none; }
.pb-dostawa.pb-pk .pb-dost-pk { display:block; }
</style>
<script>
jQuery( function ( $ ) {
	$( document ).on( 'change', '.pb-dostawa select', function () { $( this ).closest( '.pb-dostawa' ).toggleClass( 'pb-pk', this.value === 'paczkomat' ); } );
} );
</script>
<?php } );
add_action( 'woocommerce_process_shop_order_meta', function ( $id ) {
	if ( empty( $_POST['pb_dostawa_nonce'] ) || ! wp_verify_nonce( $_POST['pb_dostawa_nonce'], 'pb_dostawa' ) ) return;
	$nowa = sanitize_key( $_POST['pb_dost_nowa'] ?? '' );
	if ( ! in_array( $nowa, array( 'paczkomat', 'kurier', 'pobranie', 'odbior' ), true ) ) return;
	$o = wc_get_order( $id ); if ( ! $o ) return;
	list( $stara, $s ) = pbfish_dostawa_obecna( $o );
	$pk    = strtoupper( sanitize_text_field( wp_unslash( $_POST['pb_dost_pk'] ?? '' ) ) );
	$koszt = (float) str_replace( ',', '.', (string) wp_unslash( $_POST['pb_dost_koszt'] ?? '0' ) );
	if ( 'paczkomat' === $nowa && '' === $pk ) { $o->add_order_note( 'Zmiana dostawy NIE wykonana: brak kodu Paczkomatu.' ); return; }
	$ids = (array) get_option( 'pbfish_shipping_ids', array() );
	if ( ! $s ) { $s = new WC_Order_Item_Shipping(); $o->add_item( $s ); }
	if ( isset( $ids[ $nowa ] ) ) {
		$m = WC_Shipping_Zones::get_shipping_method( (int) $ids[ $nowa ] );
		$s->set_method_id( 'flat_rate' ); $s->set_instance_id( (int) $ids[ $nowa ] );
		$s->set_method_title( $m ? $m->get_title() : $nowa );
	} else { $s->set_method_id( 'pb_reczna' ); $s->set_instance_id( 0 ); $s->set_method_title( 'Odbiór osobisty' ); }
	$s->set_total( $koszt > 0 ? round( $koszt / 1.23, 4 ) : 0 ); $s->set_taxes( array( 'total' => array() ) ); $s->save();
	if ( 'paczkomat' === $nowa ) pbfish_zam_paczkomat( $o, $pk );
	else { $o->delete_meta_data( 'apaczka_delivery_point' ); $o->delete_meta_data( 'alsendo_connect_delivery_point' ); $o->delete_meta_data( '_pb_paczkomat' ); }
	if ( 'paczkomat' === $stara && 'paczkomat' !== $nowa ) {
		foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'country' ) as $f ) $o->{"set_shipping_$f"}( $o->{"get_billing_$f"}() );
	}
	if ( ! $o->get_shipping_phone() ) $o->set_shipping_phone( $o->get_billing_phone() );
	if ( 'pobranie' === $nowa ) { $o->set_payment_method( 'cod' ); $o->set_payment_method_title( 'Za pobraniem' ); }
	$o->calculate_totals( true );
	$o->add_order_note( 'Zmiana dostawy: ' . $stara . ' → ' . $s->get_method_title() . ( 'paczkomat' === $nowa ? ' ' . $pk : '' ) . ', koszt ' . wc_format_localized_price( $koszt ) . ' zł brutto, razem ' . wc_format_localized_price( $o->get_total() ) . ' zł.' . ( 'pobranie' === $stara && 'pobranie' !== $nowa ? ' UWAGA: sprawdź metodę płatności (była za pobraniem).' : '' ) );
	$o->delete_meta_data( 'alsendo_connect_wc_order' ); // Apaczka zbuduje dane przesyłki od nowa (odbiorca, punkt, pobranie)
	$o->save();
	// pobranie = nie czekamy na wpłatę → z „Nowe – czeka na płatność” od razu „Do realizacji” (jak zamówienie złożone za pobraniem; 2026-12-10)
	if ( 'pobranie' === $nowa && $o->has_status( array( 'on-hold', 'pending' ) ) ) $o->update_status( 'processing', 'Zmiana na pobranie – nie czekamy na płatność.' );
	if ( 'odbior' !== $nowa ) pbfish_zam_apaczka( $o->get_id() );
}, 60 ); // po zapisie danych zamówienia przez WooCommerce (40), żeby nie nadpisało adresu

// Apaczka (Alsendo 1.1.9) przy „Aktualizuj” zapisuje tylko ustawienia paczki – zmienione dane ODBIORCY (miasto, telefon…)
// wracały po odświeżeniu. Zapisujemy je z formularza ramki do meta alsendo_connect_wc_order[receiver].
add_action( 'woocommerce_process_shop_order_meta', function ( $id ) {
	if ( empty( $_POST['_apaczka']['receiver'] ) || ! is_array( $_POST['_apaczka']['receiver'] ) ) return;
	if ( empty( $_POST['alsendo_connect_order_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['alsendo_connect_order_metabox_nonce'] ) ), 'alsendo_connect_order_metabox' ) ) return;
	if ( ! empty( $_POST['pb_dost_nowa'] ) ) return; // zmiana dostawy buduje dane odbiorcy od nowa
	$o = wc_get_order( $id ); if ( ! $o ) return;
	$m = $o->get_meta( 'alsendo_connect_wc_order' ); if ( ! is_array( $m ) ) return;
	$r = map_deep( wp_unslash( $_POST['_apaczka']['receiver'] ), 'sanitize_text_field' );
	$m['receiver'] = array_merge( (array) ( $m['receiver'] ?? array() ), $r );
	$o->update_meta_data( 'alsendo_connect_wc_order', $m );
	$o->save();
}, 70 );

// Lista zamówień: ręczny numer nadania w kolumnie statusu przesyłki Apaczki (Alsendo pokazuje tylko swoje przesyłki).
function pbfish_lista_nadanie( $column, $order ) {
	if ( 'alsendo_connect_shipping_statuses' !== $column ) return;
	$o = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $o ) return;
	$nr = trim( (string) $o->get_meta( '_pb_nr_nadania' ) );
	if ( '' === $nr ) return;
	$p = pbfish_przewoznicy()[ $o->get_meta( '_pb_przewoznik' ) ] ?? pbfish_przewoznicy()['inny'];
	$t = esc_html( $p[0] . ': ' . $nr );
	echo '<div style="margin-top:4px;font-size:12px">📦 ' . ( $p[1] ? '<a href="' . esc_url( $p[1] . rawurlencode( $nr ) ) . '" target="_blank" onclick="event.stopPropagation()">' . $t . '</a>' : $t ) . '</div>';
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'pbfish_lista_nadanie', 20, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'pbfish_lista_nadanie', 20, 2 );

// Apaczka: polskie tłumaczenie „Shipment directly at the point” brzmiało „Dostawa do punktu” i myliło się z dostawą do
// klienta (Paczkomat). To sposób NADANIA przez nas – zanosimy paczkę do punktu (POINT) albo kurier ją odbiera (COURIER).
add_filter( 'gettext_alsendo-connect', function ( $t, $orig ) {
	if ( 'Shipment directly at the point' === $orig ) return 'Nadanie: zanoszę do punktu';
	if ( 'Courier pickup request' === $orig ) return 'Nadanie: kurier odbiera';
	return $t;
}, 10, 2 );

// Lista zamówień – kolumna przesyłki: zamiast „Jeszcze nie utworzono (PL: …)” i wyboru sposobu nadania tylko dwa
// oznaczenia: forma dostawy (Paczkomat / Kurier / !POBRANIE!) i płatność (OPŁACONE zielone / NIEOPŁACONE czerwone).
// Numer listu, etykieta i błędy Apaczki zostają. Pobranie: tylko !POBRANIE! (bez oznaczenia płatności).
function pbfish_lista_oznaczenia( $column, $order ) {
	if ( 'alsendo_connect_shipping_statuses' !== $column ) return;
	$o = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $o ) return;
	list( $typ ) = pbfish_dostawa_obecna( $o );
	$D = array( 'paczkomat' => array( 'Paczkomat', 'pb-l-dost' ), 'kurier' => array( 'Kurier', 'pb-l-dost' ), 'pobranie' => array( '!POBRANIE!', 'pb-l-pobr' ), 'odbior' => array( 'Odbiór osobisty', 'pb-l-dost' ) );
	$oplacone = 'cod' !== $o->get_payment_method() && $o->is_paid();
	echo '<div class="pb-l">';
	if ( isset( $D[ $typ ] ) ) echo '<span class="pb-l-b ' . $D[ $typ ][1] . '">' . esc_html( $D[ $typ ][0] ) . '</span>';
	if ( 'cod' !== $o->get_payment_method() && ! $o->has_status( array( 'cancelled', 'refunded', 'failed', 'trash' ) ) ) echo '<span class="pb-l-b ' . ( $oplacone ? 'pb-l-ok">OPŁACONE' : 'pb-l-nie">NIEOPŁACONE' ) . '</span>';
	echo '</div>';
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'pbfish_lista_oznaczenia', 5, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'pbfish_lista_oznaczenia', 5, 2 );
add_filter( 'manage_woocommerce_page_wc-orders_columns', function ( $c ) { if ( isset( $c['alsendo_connect_shipping_statuses'] ) ) $c['alsendo_connect_shipping_statuses'] = 'Wysyłka / płatność'; return $c; }, 20 );
add_action( 'admin_head', function () { ?>
<style>
.column-alsendo_connect_shipping_statuses .pb-l { display:flex; flex-wrap:wrap; gap:4px; margin-bottom:4px; }
.pb-l-b { display:inline-block; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:700; line-height:1.3; }
.pb-l-dost { background:#e3eef3; color:#0b4f6c; }
.pb-l-pobr { background:#e07a1f; color:#fff; }
.pb-l-ok { background:#d7f0dd; color:#14692b; }
.pb-l-nie { background:#fbdcdc; color:#b11d1d; }
/* bez „Jeszcze nie utworzono (PL: …)”, „PL: …” i wyboru sposobu nadania; linki, etykieta i błędy zostają */
.column-alsendo_connect_shipping_statuses .alsendo-connect-inside-td, .column-alsendo_connect_shipping_statuses .alsendo-connect-status-inside-td { font-size:0; }
td.column-alsendo_connect_shipping_statuses select#alsendo-connect-bulk-template-select, .column-alsendo_connect_shipping_statuses select, .column-alsendo_connect_shipping_statuses .select2, .column-alsendo_connect_shipping_statuses .alsendo-method-name, .column-alsendo_connect_shipping_statuses .alsendo-connect-status-inside-td br { display:none !important; }
.column-alsendo_connect_shipping_statuses .alsendo-connect-status-inside-td a, .column-alsendo_connect_shipping_statuses .alsendo_connect_order_list_status_error { font-size:12px; }
</style>
<?php } );

/* ---------- Wiadomość do klienta z zamówienia (e-mail z sklep@pbfish.pl, szablon sklepu) ----------
 * Ramka pod listą produktów. Wysyła WooCommerce „Notatka dla klienta” (customer_note) – temat „Wiadomość od PB Fish –
 * zamówienie nr X”, treść w szablonie maili sklepu; wiadomość zapisuje się w notatkach zamówienia. */
add_action( 'add_meta_boxes', function () {
	foreach ( array( 'shop_order', 'woocommerce_page_wc-orders' ) as $ekran ) {
		add_meta_box( 'pb-wiadomosc', 'Wiadomość do klienta (e-mail z sklep@pbfish.pl)', function ( $obj ) {
			$o = $obj instanceof WC_Order ? $obj : wc_get_order( $obj->ID );
			if ( ! $o || ! $o->get_id() ) return;
			$mail = $o->get_billing_email();
			if ( ! is_email( $mail ) ) { echo '<p>Zamówienie nie ma adresu e-mail klienta – dopisz go w „Dane do faktury”, aby wysłać wiadomość.</p>'; return; }
			echo '<p class="pb-w-do">Do: <b>' . esc_html( $o->get_formatted_billing_full_name() ) . '</b> &lt;' . esc_html( $mail ) . '&gt; · temat: „Wiadomość od PB Fish – zamówienie nr ' . esc_html( $o->get_order_number() ) . '”</p>';
			echo '<textarea id="pb-w-tresc" rows="5" placeholder="Dzień dobry, …"></textarea>';
			echo '<p><button type="button" class="button button-primary" id="pb-w-wyslij" data-id="' . (int) $o->get_id() . '" data-nonce="' . esc_attr( wp_create_nonce( 'pb_w_' . $o->get_id() ) ) . '">Wyślij do klienta</button> <span id="pb-w-stan"></span></p>';
			$hist = wc_get_order_notes( array( 'order_id' => $o->get_id(), 'type' => 'customer' ) );
			if ( $hist ) {
				echo '<div class="pb-w-hist"><b>Wysłane wiadomości:</b>';
				foreach ( $hist as $n ) echo '<div class="pb-w-n"><time>' . esc_html( $n->date_created->date_i18n( 'j.m.Y H:i' ) ) . '</time>' . wpautop( wp_kses_post( $n->content ) ) . '</div>';
				echo '</div>';
			}
		}, $ekran, 'normal', 'high' );
	}
} );
add_action( 'wp_ajax_pbfish_wiadomosc', function () {
	$id = (int) ( $_POST['id'] ?? 0 );
	if ( ! current_user_can( 'edit_shop_orders' ) || ! wp_verify_nonce( $_POST['nonce'] ?? '', 'pb_w_' . $id ) ) wp_send_json_error( 'Brak uprawnień.' );
	$o = wc_get_order( $id );
	$t = trim( sanitize_textarea_field( wp_unslash( $_POST['tresc'] ?? '' ) ) );
	if ( ! $o || '' === $t ) wp_send_json_error( 'Wpisz treść wiadomości.' );
	if ( ! is_email( $o->get_billing_email() ) ) wp_send_json_error( 'Brak adresu e-mail klienta.' );
	$o->add_order_note( $t, 1, true ); // 1 = notatka dla klienta → e-mail customer_note
	wp_send_json_success( 'Wysłano.' );
} );
add_action( 'admin_footer', function () {
	$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $ekran || ! in_array( $ekran->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) return; ?>
<style>
#pb-wiadomosc textarea { width:100%; font-size:14px; }
#pb-wiadomosc .pb-w-do { color:#50575e; margin-top:0; }
#pb-wiadomosc .pb-w-hist { margin-top:10px; border-top:1px solid #e3e9ee; padding-top:8px; }
#pb-wiadomosc .pb-w-n { background:#f4f7f9; border-left:3px solid #0b4f6c; padding:6px 10px; margin:6px 0; }
#pb-wiadomosc .pb-w-n time { font-size:12px; color:#646970; } #pb-wiadomosc .pb-w-n p { margin:4px 0; }
</style>
<script>
jQuery( function ( $ ) {
	var w = $( '#pb-wiadomosc' ), poz = $( '#woocommerce-order-items' );
	if ( w.length && poz.length ) poz.after( w ); // pod listą produktów
	$( '#pb-w-wyslij' ).on( 'click', function () {
		var b = $( this ), t = $.trim( $( '#pb-w-tresc' ).val() );
		if ( ! t ) { $( '#pb-w-stan' ).text( 'Wpisz treść.' ); return; }
		b.prop( 'disabled', true ); $( '#pb-w-stan' ).text( 'Wysyłam…' );
		$.post( ajaxurl, { action: 'pbfish_wiadomosc', id: b.data( 'id' ), nonce: b.data( 'nonce' ), tresc: t } ).done( function ( r ) {
			if ( r && r.success ) { $( '#pb-w-stan' ).css( 'color', '#14692b' ).text( '✓ Wysłano do klienta.' ); setTimeout( function () { location.reload(); }, 900 ); }
			else { $( '#pb-w-stan' ).css( 'color', '#b11d1d' ).text( ( r && r.data ) || 'Błąd wysyłki.' ); b.prop( 'disabled', false ); }
		} ).fail( function () { $( '#pb-w-stan' ).css( 'color', '#b11d1d' ).text( 'Błąd połączenia.' ); b.prop( 'disabled', false ); } );
	} );
} );
</script>
<?php } );
// Mail „Wiadomość od PB Fish”: zamiast technicznego „Do zamówienia dodano notatkę:”
add_filter( 'gettext_woocommerce', function ( $t, $orig ) {
	if ( 'The following note has been added to your order:' === $orig ) return 'Przesyłamy wiadomość w sprawie Twojego zamówienia:';
	if ( 'As a reminder, here are your order details:' === $orig ) return 'Szczegóły zamówienia:';
	return $t;
}, 10, 2 );


// Zmiana ceny brutto pozycji z ramki „Do kasy” (zamiast pól netto WooCommerce). Bez maila do klienta.
add_action( 'wp_ajax_pbfish_cena', function () {
	$oid = (int) ( $_POST['order'] ?? 0 ); $iid = (int) ( $_POST['item'] ?? 0 );
	if ( ! current_user_can( 'edit_shop_orders' ) || ! wp_verify_nonce( $_POST['nonce'] ?? '', 'pb_cena_' . $oid ) ) wp_send_json_error( 'Brak uprawnień.' );
	$o = wc_get_order( $oid ); $it = $o ? $o->get_item( $iid ) : null;
	if ( ! $it || ! $it instanceof WC_Order_Item_Product ) wp_send_json_error( 'Nie znaleziono pozycji.' );
	$m = $o->get_meta( 'alsendo_connect_wc_order' );
	if ( ! empty( $m['package_send'] ) || $o->get_meta( '_pb_nr_nadania' ) ) wp_send_json_error( 'Paczka już nadana – ceny nie zmieniamy.' );
	$cena = (float) str_replace( array( ' ', ',' ), array( '', '.' ), wp_unslash( $_POST['cena'] ?? '' ) );
	if ( $cena <= 0 || $cena > 100000 ) wp_send_json_error( 'Podaj prawidłową cenę brutto, np. 149,90.' );
	$q = max( 1, (int) $it->get_quantity() );
	$stara = round( ( (float) $it->get_total() + (float) $it->get_total_tax() ) / $q, 2 );
	$st = (float) $it->get_total() > 0 ? ( (float) $it->get_total_tax() / (float) $it->get_total() ) : 0.23; // stawka VAT pozycji
	if ( $st <= 0 ) $st = 0.23;
	$netto = round( $cena * $q / ( 1 + $st ), 6 );
	$it->set_subtotal( $netto ); $it->set_total( $netto ); $it->save();
	$o->calculate_totals( true );
	$o->add_order_note( 'Cena ' . preg_split( '/\s+[–-]\s+/u', $it->get_name(), 2 )[0] . ': ' . number_format( $stara, 2, ',', ' ' ) . ' → ' . number_format( $cena, 2, ',', ' ' ) . ' zł brutto/szt. (zmiana w panelu przez ' . wp_get_current_user()->display_name . '). Razem: ' . number_format( (float) $o->get_total(), 2, ',', ' ' ) . ' zł.' );
	if ( is_array( $m ) && 'cod' === $o->get_payment_method() ) { $o->delete_meta_data( 'alsendo_connect_wc_order' ); $o->save(); if ( function_exists( 'pbfish_zam_apaczka' ) ) pbfish_zam_apaczka( $oid ); } // nowa kwota pobrania
	else $o->save();
	wp_send_json_success( 'Zapisano. Razem: ' . number_format( (float) $o->get_total(), 2, ',', ' ' ) . ' zł.' );
} );
add_action( 'admin_footer', function () {
	$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $ekran || ! in_array( $ekran->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) return; ?>
<style>
#pb-brutto .pb-b-zm { font-size:12px; margin-top:2px; } #pb-brutto .pb-b-zm input { width:80px; text-align:right; font-size:14px; }
#pb-brutto .pb-b-zm-f { display:inline-flex; gap:4px; align-items:center; justify-content:flex-end; } #pb-brutto .pb-b-zm-f[hidden] { display:none; }
</style>
<script>
jQuery( function ( $ ) {
	$( document ).on( 'click', '.pb-b-zm-l', function ( e ) { e.preventDefault(); $( this ).hide().next().prop( 'hidden', false ).find( 'input' ).focus().select(); } );
	$( document ).on( 'keydown', '.pb-b-zm input', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); $( this ).siblings( '.pb-b-zm-z' ).click(); } } );
	$( document ).on( 'click', '.pb-b-zm-z', function () {
		var b = $( this ), v = b.siblings( 'input' ).val();
		b.prop( 'disabled', true ).text( '…' );
		$.post( ajaxurl, { action: 'pbfish_cena', order: b.data( 'order' ), item: b.data( 'item' ), nonce: b.data( 'nonce' ), cena: v } ).done( function ( r ) {
			if ( r && r.success ) { b.text( '✓' ); location.reload(); }
			else { alert( ( r && r.data ) || 'Błąd zapisu.' ); b.prop( 'disabled', false ).text( 'Zapisz' ); }
		} ).fail( function () { b.prop( 'disabled', false ).text( 'Zapisz' ); } );
	} );
} );
</script>
<?php } );

// zamówienia ze sklepu: po zapisaniu danych przez Apaczkę (koszyk blokowy i klasyczny)
add_action( 'woocommerce_store_api_checkout_order_processed', function ( $order ) { pbfish_apaczka_wymiary_fix( $order->get_id() ); }, 50 );
add_action( 'woocommerce_checkout_order_processed', function ( $order_id ) { pbfish_apaczka_wymiary_fix( $order_id ); }, 50 );


// Dodanie / usunięcie / zamiana produktu w zamówieniu (ramka „Do kasy”), ze stanem magazynu. Bez maila do klienta.
add_action( 'wp_ajax_pbfish_pozycja', function () {
	$oid = (int) ( $_POST['order'] ?? 0 );
	if ( ! current_user_can( 'edit_shop_orders' ) || ! wp_verify_nonce( $_POST['nonce'] ?? '', 'pb_cena_' . $oid ) ) wp_send_json_error( 'Brak uprawnień.' );
	$o = wc_get_order( $oid ); if ( ! $o ) wp_send_json_error( 'Brak zamówienia.' );
	$m = $o->get_meta( 'alsendo_connect_wc_order' );
	if ( ! empty( $m['package_send'] ) || $o->get_meta( '_pb_nr_nadania' ) || $o->has_status( array( 'completed', 'cancelled', 'refunded' ) ) ) wp_send_json_error( 'Paczka już nadana albo zamówienie zamknięte – nie zmieniamy produktów.' );
	$zdejmuj = (bool) $o->get_data_store()->get_stock_reduced( $oid ); // stan zdejmujemy tylko, gdy zamówienie już go zdjęło
	$op = sanitize_key( $_POST['op'] ?? '' ); $iid = (int) ( $_POST['item'] ?? 0 );
	$notatki = array();
	$usun = function ( $iid ) use ( $o, &$notatki ) {
		$it = $o->get_item( $iid );
		if ( ! $it instanceof WC_Order_Item_Product ) return false;
		$r = (int) $it->get_meta( '_reduced_stock' ); $p = $it->get_product();
		if ( $r && $p && $p->managing_stock() ) wc_update_product_stock( $p, $r, 'increase' );
		$notatki[] = 'usunięto: ' . $it->get_quantity() . '× ' . preg_split( '/\s+[–-]\s+/u', $it->get_name(), 2 )[0] . ( $r ? ' (stan +' . $r . ')' : '' );
		$o->remove_item( $iid ); return true;
	};
	if ( 'usun' === $op ) {
		if ( count( $o->get_items() ) < 2 ) wp_send_json_error( 'To jedyny produkt w zamówieniu – użyj „zamień” albo anuluj zamówienie.' );
		if ( ! $usun( $iid ) ) wp_send_json_error( 'Nie znaleziono pozycji.' );
	} elseif ( in_array( $op, array( 'dodaj', 'zamien' ), true ) ) {
		$sku = trim( explode( ' — ', (string) wp_unslash( $_POST['produkt'] ?? '' ) )[0] );
		$pid = $sku ? wc_get_product_id_by_sku( $sku ) : 0; $p = $pid ? wc_get_product( $pid ) : null;
		if ( ! $p || $p->is_type( 'variable' ) ) wp_send_json_error( 'Wybierz produkt z listy (kod SKU).' );
		$q = max( 1, (int) ( $_POST['ile'] ?? 1 ) );
		if ( $p->managing_stock() && $q > (int) $p->get_stock_quantity() && empty( $_POST['mimo'] ) ) wp_send_json_error( array( 'brak' => 1, 'msg' => 'Na stanie jest tylko ' . (int) $p->get_stock_quantity() . ' szt. ' . $p->get_name() . '. Dodać mimo to?' ) );
		if ( 'zamien' === $op && ! $usun( $iid ) ) wp_send_json_error( 'Nie znaleziono pozycji do zamiany.' );
		$nid = $o->add_product( $p, $q ); $nit = $o->get_item( $nid );
		if ( $zdejmuj && $p->managing_stock() ) { wc_update_product_stock( $p, $q, 'decrease' ); $nit->add_meta_data( '_reduced_stock', $q, true ); $nit->save(); }
		$notatki[] = 'dodano: ' . $q . '× ' . preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0] . ' (' . number_format( (float) wc_get_price_including_tax( $p ), 2, ',', ' ' ) . ' zł/szt.' . ( $zdejmuj && $p->managing_stock() ? ', stan −' . $q : '' ) . ')';
	} else wp_send_json_error( 'Nieznana operacja.' );
	$o->calculate_totals( true );
	$o->add_order_note( 'Zmiana produktów (' . wp_get_current_user()->display_name . '): ' . implode( '; ', $notatki ) . '. Razem: ' . number_format( (float) $o->get_total(), 2, ',', ' ' ) . ' zł.' );
	$o->save();
	if ( is_array( $m ) ) { $o->delete_meta_data( 'alsendo_connect_wc_order' ); $o->save(); if ( function_exists( 'pbfish_zam_apaczka' ) ) pbfish_zam_apaczka( $oid ); } // nowa kwota pobrania i wymiary paczki
	// podpowiedzi: Paczkomat a długa wędka, próg darmowej dostawy
	$uw = array(); list( $typ, $sh ) = pbfish_dostawa_obecna( $o );
	$w = function_exists( 'pbfish_paczka_dla_produktow' ) ? pbfish_paczka_dla_produktow( array_map( fn( $it ) => $it->get_product_id(), array_values( $o->get_items() ) ) ) : null;
	if ( 'paczkomat' === $typ && $w && (int) $w > 64 ) $uw[] = 'UWAGA: w zamówieniu jest długa wędka, która nie mieści się w Paczkomacie – zmień dostawę na kuriera (ramka „Zmiana dostawy”).';
	$prod = 0; foreach ( $o->get_items() as $it ) $prod += (float) $it->get_total() + (float) $it->get_total_tax();
	$prog = (float) get_option( 'pbfish_darmowa_od', 199 ); $kd = $sh ? (float) $sh->get_total() + (float) $sh->get_total_tax() : 0;
	if ( in_array( $typ, array( 'paczkomat', 'kurier' ), true ) && $prod >= $prog && $kd > 0 ) $uw[] = 'Produkty za ' . number_format( $prod, 2, ',', ' ' ) . ' zł – przysługuje darmowa dostawa (od ' . (int) $prog . ' zł). Ustaw koszt 0 w ramce „Zmiana dostawy”.';
	if ( in_array( $typ, array( 'paczkomat', 'kurier' ), true ) && $prod < $prog && 0.0 === $kd ) $uw[] = 'Produkty za ' . number_format( $prod, 2, ',', ' ' ) . ' zł – poniżej progu darmowej dostawy. Jeśli doliczasz dostawę, zmień koszt w ramce „Zmiana dostawy”.';
	wp_send_json_success( implode( "\n", $uw ) );
} );
add_action( 'admin_footer', function () {
	$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $ekran || ! in_array( $ekran->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) return; ?>
<style>
#pb-brutto .pb-b-dodaj td { border-bottom:0; } #pb-brutto .pb-b-dodaj-f { margin-top:6px; } #pb-brutto .pb-b-dodaj-p { width:min(520px,60%); }
#pb-brutto .pb-b-dodaj-t { font-weight:600; margin-bottom:4px; color:#e07a1f; } #pb-brutto .pb-b-usun { color:#b11d1d; }
</style>
<script>
jQuery( function ( $ ) {
	var f = function () { return $( '#pb-brutto .pb-b-dodaj-f' ); };
	function wyslij( dane, cb ) {
		var x = f(); dane.action = 'pbfish_pozycja'; dane.order = x.data( 'order' ); dane.nonce = x.data( 'nonce' );
		$.post( ajaxurl, dane ).done( function ( r ) {
			if ( r && r.success ) { if ( r.data ) alert( r.data ); location.reload(); return; }
			if ( r && r.data && r.data.brak ) { if ( confirm( r.data.msg ) ) { dane.mimo = 1; wyslij( dane, cb ); } else cb(); return; }
			alert( ( r && r.data ) || 'Błąd zapisu.' ); cb();
		} ).fail( function () { alert( 'Błąd połączenia.' ); cb(); } );
	}
	$( document ).on( 'click', '.pb-b-dodaj-l', function ( e ) { e.preventDefault(); var x = f(); x.data( 'op', 'dodaj' ).data( 'item', 0 ).prop( 'hidden', false ).find( '.pb-b-dodaj-t' ).text( '' ); x.find( '.pb-b-dodaj-z' ).text( 'Dodaj' ); x.find( '.pb-b-dodaj-p' ).val( '' ).focus(); } );
	$( document ).on( 'click', '.pb-b-zam', function ( e ) { e.preventDefault(); var x = f(); x.data( 'op', 'zamien' ).data( 'item', $( this ).data( 'item' ) ).prop( 'hidden', false ).find( '.pb-b-dodaj-t' ).text( 'Zamień „' + $( this ).data( 'nazwa' ) + '” na:' ); x.find( '.pb-b-dodaj-z' ).text( 'Zamień' ); x.find( '.pb-b-dodaj-p' ).val( '' ).focus(); $( 'html,body' ).animate( { scrollTop: x.offset().top - 120 }, 200 ); } );
	$( document ).on( 'click', '.pb-b-dodaj-x', function ( e ) { e.preventDefault(); f().prop( 'hidden', true ); } );
	$( document ).on( 'keydown', '.pb-b-dodaj-p, .pb-b-dodaj-q', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); f().find( '.pb-b-dodaj-z' ).click(); } } );
	$( document ).on( 'click', '.pb-b-dodaj-z', function () {
		var x = f(), b = $( this ); b.prop( 'disabled', true );
		wyslij( { op: x.data( 'op' ) || 'dodaj', item: x.data( 'item' ) || 0, produkt: x.find( '.pb-b-dodaj-p' ).val(), ile: x.find( '.pb-b-dodaj-q' ).val() }, function () { b.prop( 'disabled', false ); } );
	} );
	$( document ).on( 'click', '.pb-b-usun', function ( e ) {
		e.preventDefault(); var a = $( this );
		if ( ! confirm( 'Usunąć ten produkt z zamówienia? Sztuki wrócą na stan.' ) ) return;
		wyslij( { op: 'usun', item: a.data( 'item' ) }, function () {} );
	} );
} );
</script>
<?php } );

// Lista zamówień, kolumna „Pochodzenie”: wyraźne oznaczenie zamówień z Facebooka.
// Płatna reklama (utm_medium=paid, źródło fb/ig) → „FB Ads” + numer kampanii; wejście z posta/rolki (referrer facebook) → „FB – post/rolka”.
function pbfish_lista_fb( $column, $order ) {
	if ( 'origin' !== $column ) return;
	$o = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $o ) return;
	$g = fn( $k ) => strtolower( (string) $o->get_meta( '_wc_order_attribution_' . $k ) );
	$zr = $g( 'utm_source' ); $med = $g( 'utm_medium' ); $ref = $g( 'referrer' );
	$fb = in_array( $zr, array( 'fb', 'facebook', 'ig', 'instagram', 'an', 'msg', 'meta' ), true );
	if ( $fb && in_array( $med, array( 'paid', 'cpc', 'ppc', 'paid_social' ), true ) ) {
		$kamp = trim( (string) $o->get_meta( '_wc_order_attribution_utm_campaign' ) ) ?: trim( (string) $o->get_meta( '_wc_order_attribution_utm_id' ) );
		echo '<div class="pb-fb pb-fb-ads">FB Ads' . ( in_array( $zr, array( 'ig', 'instagram' ), true ) ? ' (Instagram)' : '' ) . '</div>' . ( $kamp ? '<div class="pb-fb-k">kampania ' . esc_html( $kamp ) . '</div>' : '' );
	} elseif ( $fb || preg_match( '#(^|//)(l\.|m\.|www\.|lm\.)?facebook\.com|instagram\.com#', $ref ) || false !== strpos( $g( 'session_entry' ), 'fbclid=' ) ) { // fbclid = kliknięcie z Facebooka
		echo '<div class="pb-fb pb-fb-org">FB – post / rolka</div>';
	}
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'pbfish_lista_fb', 5, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'pbfish_lista_fb', 5, 2 );
add_action( 'admin_head', function () { ?>
<style>
.pb-fb { display:inline-block; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:700; margin-bottom:3px; }
.pb-fb-ads { background:#1877f2; color:#fff; } .pb-fb-org { background:#e7f0fd; color:#1459b8; }
.pb-fb-k { font-size:11px; color:#50575e; margin-bottom:4px; word-break:break-all; }
</style>
<?php } );
