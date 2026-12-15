<?php
/**
 * Feed produktów dla narzędzia Allegro (projekt molly-allegro) - format Google Merchant (RSS 2.0, xmlns:g).
 * Adres: https://pbfish.pl/feed-allegro-<token>.xml  (token w opcji pbfish_feed_token, tworzy go setup/magazyn.php).
 * Generowany w locie przy każdym pobraniu (zawsze aktualne stany i ceny). Działa także w trybie „Już wkrótce”.
 *
 * Jeden <item> = jedno SKU (produkt prosty albo wariant). Wszystkie opublikowane produkty, także ze stanem 0.
 * Bez danych klientów i bez cen zakupu.
 * <g:item_group_id>: wspólne dla tego samego modelu (PBF-<model>), np. kolory i gramatury balansówki Ice Loke;
 * produkt bez modelu: PBF-<ID produktu>. Nie zmienia się przy zmianie nazw ani kategorii.
 */

add_action( 'parse_request', function () {
	$token = get_option( 'pbfish_feed_token' );
	if ( ! $token ) return;
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	// feed-allegro-<token>.xml – dla narzędzia Allegro (opis HTML); feed-google-<token>.xml – Google Merchant Center
	// (opis zwykłym tekstem, bez pustego GTIN) – ten sam token.
	$google = hash_equals( 'feed-google-' . $token . '.xml', $path );
	if ( ! $google && ! hash_equals( 'feed-allegro-' . $token . '.xml', $path ) ) return;
	nocache_headers();
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	echo pbfish_feed_xml( $google );
	exit;
}, 0 );

function pbfish_feed_x( $s ) { return htmlspecialchars( (string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8' ); }
function pbfish_feed_cdata( $s ) { return '<![CDATA[' . str_replace( ']]>', ']]]]><![CDATA[>', (string) $s ) . ']]>'; }

// Ścieżka kategorii bez podkategorii marek (marka jest w <g:brand>), np. "Wędkarstwo podlodowe > Wędki podlodowe".
function pbfish_feed_kategoria( $product_id ) {
	$best = null; $glebokosc = -1;
	foreach ( wc_get_product_terms( $product_id, 'product_cat' ) as $t ) {
		if ( strpos( $t->slug, 'wedki-' ) === 0 && $t->slug !== 'wedki-podlodowe' ) continue; // podkategorie marek
		$d = count( get_ancestors( $t->term_id, 'product_cat' ) );
		if ( $d > $glebokosc ) { $glebokosc = $d; $best = $t; }
	}
	if ( ! $best ) return '';
	$sciezka = array_reverse( array_map( function ( $id ) { return get_term( $id, 'product_cat' )->name; }, get_ancestors( $best->term_id, 'product_cat' ) ) );
	$sciezka[] = $best->name;
	return implode( ' > ', $sciezka );
}

function pbfish_feed_xml( $google = false ) {
	$ETYKIETY = array( 'pa_marka' => 'Marka', 'pa_model' => 'Model', 'pa_waga' => 'Waga', 'pa_dlugosc' => 'Długość', 'pa_kolor' => 'Kolor', 'pa_metoda' => 'Metoda' );
	$out = array();
	$out[] = '<?xml version="1.0" encoding="UTF-8"?>';
	$out[] = '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">';
	$out[] = '<channel>';
	$out[] = '<title>' . pbfish_feed_x( get_bloginfo( 'name' ) ) . '</title>';
	$out[] = '<link>' . pbfish_feed_x( home_url( '/' ) ) . '</link>';
	$out[] = '<description>Feed produktów pbfish.pl dla Allegro (wygenerowano ' . gmdate( 'c' ) . ')</description>';

	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'type' => array( 'simple', 'variable' ), 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
		if ( ! $google && get_post_meta( $p->get_id(), '_pb_zestaw', true ) ) continue; // zestawy tylko w sklepie i Google (Allegro: stany po SKU składników)
		$pozycje = $p->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $p->get_children() ) ) : array( $p );
		$model   = wc_get_product_terms( $p->get_id(), 'pa_model' );
		$grupa   = $model ? 'PBF-' . $model[0]->slug : 'PBF-' . $p->get_id(); // stałe: model (slug) albo ID produktu
		$nazwa_r = preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 ); // nazwa bez dopisku „– na okonia”
		$typ     = pbfish_feed_kategoria( $p->get_id() );
		// Allegro: stały klucz typu w narzędziu Allegro (zatwierdzony typ „Wędkarstwo podlodowe > Blachy podlodowe” → kategoria Błystki).
		// Kategoria w sklepie nazywa się „Blaszki podlodowe” (2026-12-13) – do Allegro idzie stara nazwa, żeby nie zgubić mapowania.
		if ( ! $google ) $typ = strtr( $typ, array( 'Blaszki podlodowe' => 'Blachy podlodowe' ) );
		// Oryginalne pliki JPG/PNG (sklep pokazuje WebP, ale feed dla Allegro/Google dostaje oryginał)
		$galeria = array_map( 'wp_get_original_image_url', $p->get_gallery_image_ids() );

		foreach ( $pozycje as $i ) {
			if ( ! $i->get_sku() ) continue;
			if ( $google && $i->is_type( 'variation' ) && 'publish' !== $i->get_status() ) continue; // wyłączony wariant: nie do Google (na stronie go nie ma); Allegro dostaje stan 0
			$wariant = $i->is_type( 'variation' );
			// cechy: atrybuty produktu, w wariancie nadpisane wagą i długością wariantu
			$cechy = array();
			foreach ( $ETYKIETY as $tax => $et ) { $v = $p->get_attribute( $tax ); if ( $v !== '' ) $cechy[ $tax ] = $v; }
			if ( $wariant ) {
				if ( $i->get_meta( '_pb_waga' ) )    $cechy['pa_waga']    = $i->get_meta( '_pb_waga' );
				if ( $i->get_meta( '_pb_dlugosc' ) ) $cechy['pa_dlugosc'] = $i->get_meta( '_pb_dlugosc' );
				// zabezpieczenie (2026-12-13): wariant bez _pb_waga – waga z atrybutu wariantu (inaczej tytuł/size = lista wszystkich wag rodzica)
				if ( ! $i->get_meta( '_pb_waga' ) && ( $wv = $i->get_attribute( 'pa_waga' ) ) !== '' ) $cechy['pa_waga'] = $wv;
			}
			// zestaw bez własnej marki: marka najdroższego składnika (wędki) – Google wymaga g:brand (2026-12-13)
			if ( empty( $cechy['pa_marka'] ) && function_exists( 'pbfish_zestaw_skladniki' ) && get_post_meta( $p->get_id(), '_pb_zestaw', true ) ) {
				$naj = 0;
				foreach ( pbfish_zestaw_skladniki( $p ) as list( $s ) ) {
					$sp = $s->get_parent_id() ? wc_get_product( $s->get_parent_id() ) : $s;
					if ( (float) $s->get_price() > $naj && $sp && ( $m = $sp->get_attribute( 'pa_marka' ) ) !== '' ) { $naj = (float) $s->get_price(); $cechy['pa_marka'] = $m; }
				}
			}
			$tytul = $wariant ? trim( $nazwa_r[0] . ' ' . ( $cechy['pa_waga'] ?? '' ) . ( ! empty( $cechy['pa_dlugosc'] ) ? ' / ' . $cechy['pa_dlugosc'] : '' ) ) : $nazwa_r[0];

			$zdjecia = array();
			if ( $i->get_image_id() ) $zdjecia[] = wp_get_original_image_url( $i->get_image_id() );
			if ( $p->get_image_id() ) $zdjecia[] = wp_get_original_image_url( $p->get_image_id() );
			$zdjecia = array_values( array_unique( array_filter( array_merge( $zdjecia, $galeria ) ) ) );

			$ilosc = $i->get_manage_stock() ? max( 0, (int) $i->get_stock_quantity() ) : ( $i->is_in_stock() ? 1 : 0 );
			if ( function_exists( 'pbfish_w_drodze' ) && pbfish_w_drodze( $i ) && (int) $i->get_stock_quantity() <= 0 ) $ilosc = pbfish_w_drodze_max( $i ); // półka pusta – sprzedaż z dostawy (przedsprzedaż)
			$waga  = $i->get_weight() ?: $p->get_weight();
			// rozmiar: wędki - długość, przynęty i reszta - gramatura (gdy brak, długość)
			$rozmiar = has_term( 'wedki-podlodowe', 'product_cat', $p->get_id() ) ? ( $cechy['pa_dlugosc'] ?? '' ) : ( $cechy['pa_waga'] ?? ( $cechy['pa_dlugosc'] ?? '' ) );
			if ( $rozmiar === '' && $i->is_type( 'variation' ) ) $rozmiar = (string) $i->get_attribute( 'rozmiar' ); // rękawice L/XL (atrybut lokalny) – Google: wariant musi różnić się atrybutem (2026-12-11)
			$ean   = method_exists( $i, 'get_global_unique_id' ) ? preg_replace( '/\D/', '', (string) $i->get_global_unique_id() ) : '';

			$x = array();
			$x[] = '<item>';
			$x[] = '<g:id>' . pbfish_feed_x( $i->get_sku() ) . '</g:id>';
			$x[] = '<g:item_group_id>' . pbfish_feed_x( $grupa ) . '</g:item_group_id>';
			// Allegro: unikalny tytuł i opis (meta _pb_allegro_*, setup/allegro/import-opisow.php) zamiast nazwy i opisu ze sklepu
			$al_t = $google ? '' : (string) get_post_meta( $p->get_id(), '_pb_allegro_tytul', true );
			$al_o = $google ? '' : (string) get_post_meta( $p->get_id(), '_pb_allegro_opis', true );
			if ( $al_t ) $tytul = $wariant ? trim( $al_t . ' ' . ( $cechy['pa_waga'] ?? '' ) ) : $al_t;
			$x[] = '<title>' . pbfish_feed_x( $tytul ) . '</title>';
			$x[] = '<description>' . pbfish_feed_cdata( $google ? mb_substr( trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( array( '</p>', '</li>', '</h2>', '</h3>', '<br>', '</tr>' ), array( '</p> ', '</li>; ', '</h2>. ', '</h3>: ', ' ', '</tr>; ' ), $p->get_description() ) ), ENT_QUOTES, 'UTF-8' ) ) ), 0, 4900 ) : ( $al_o ?: $p->get_description() ) ) . '</description>';
			if ( ! $google ) $x[] = '<opis_zrodlo>' . ( $al_o ? 'allegro' : 'sklep' ) . '</opis_zrodlo>';
			$x[] = '<link>' . pbfish_feed_x( $i->get_permalink() ) . '</link>';
			if ( $zdjecia ) {
				$x[] = '<g:image_link>' . pbfish_feed_x( array_shift( $zdjecia ) ) . '</g:image_link>';
				foreach ( array_slice( $zdjecia, 0, 10 ) as $z ) $x[] = '<g:additional_image_link>' . pbfish_feed_x( $z ) . '</g:additional_image_link>';
			}
			$x[] = '<g:price>' . number_format( (float) wc_get_price_including_tax( $i ), 2, '.', '' ) . ' PLN</g:price>';
			$x[] = '<g:quantity>' . $ilosc . '</g:quantity>';
			// Google: długie wędki (paczka > 64 cm) tylko Kurier InPost 17 zł (0 zł od progu) – nadpisuje stawkę z Merchant Center (15 zł)
			if ( $google && preg_match( '/^(\d+)/', (string) $p->get_meta( '_pb_paczka' ), $pk ) && (int) $pk[1] > 64 ) {
				$cena_b = (float) wc_get_price_including_tax( $i ); $prog_g = (float) get_option( 'pbfish_darmowa_od', 199 );
				$x[] = '<g:shipping><g:country>PL</g:country><g:service>Kurier InPost</g:service><g:price>' . ( $cena_b >= $prog_g ? '0.00' : '17.00' ) . ' PLN</g:price></g:shipping>';
			}
			$przed_g = function_exists( 'pbfish_przed_dni' ) ? max( pbfish_przed_dni( $p ), pbfish_przed_dni( $i ) ) : 0;
			if ( $google && $przed_g && $ilosc > 0 ) { // przedsprzedaż: Google wymaga „preorder” + data dostępności (zgodnie z kartą produktu)
				$x[] = '<g:availability>preorder</g:availability>';
				$x[] = '<g:availability_date>' . gmdate( 'Y-m-d\\TH:i\\Z', time() + $przed_g * DAY_IN_SECONDS ) . '</g:availability_date>';
			} else $x[] = '<g:availability>' . ( $ilosc > 0 ? 'in stock' : 'out of stock' ) . '</g:availability>';
			// przedsprzedaż (pbfish-przedsprzedaz.php): czas przygotowania wysyłki w dniach roboczych
			$przed = function_exists( 'pbfish_przed_dni' ) ? max( pbfish_przed_dni( $p ), pbfish_przed_dni( $i ) ) : 0;
			$x[] = '<g:max_handling_time>' . ( $przed ?: 1 ) . '</g:max_handling_time>';
			if ( $przed && ! $google ) $x[] = '<przedsprzedaz_dni>' . $przed . '</przedsprzedaz_dni>';
			if ( ! $google || strlen( $ean ) >= 8 ) $x[] = '<g:gtin>' . pbfish_feed_x( strlen( $ean ) >= 8 ? $ean : '' ) . '</g:gtin>'; // EAN tylko gdy jest w sklepie
			if ( strlen( $ean ) < 8 ) $x[] = '<g:identifier_exists>no</g:identifier_exists>'; // Google Merchant: produkt bez EAN
			$x[] = '<g:brand>' . pbfish_feed_x( $cechy['pa_marka'] ?? '' ) . '</g:brand>';
			$x[] = '<g:mpn>' . pbfish_feed_x( $i->get_sku() ) . '</g:mpn>'; // kod Iron Wolf / Straideris
			$x[] = '<g:condition>new</g:condition>';
			if ( ! empty( $cechy['pa_kolor'] ) ) $x[] = '<g:color>' . pbfish_feed_x( $cechy['pa_kolor'] ) . '</g:color>';
			if ( $rozmiar !== '' ) $x[] = '<g:size>' . pbfish_feed_x( $rozmiar ) . '</g:size>';
			if ( $waga ) $x[] = '<g:shipping_weight>' . number_format( (float) wc_get_weight( $waga, 'kg' ), 2, '.', '' ) . ' kg</g:shipping_weight>';
			if ( $typ ) $x[] = '<g:product_type>' . pbfish_feed_x( $typ ) . '</g:product_type>';
			foreach ( $cechy as $tax => $v ) {
				$x[] = '<g:product_detail><g:attribute_name>' . pbfish_feed_x( $ETYKIETY[ $tax ] ) . '</g:attribute_name><g:attribute_value>' . pbfish_feed_x( $v ) . '</g:attribute_value></g:product_detail>';
			}
			$x[] = '</item>';
			$out[] = implode( "\n", $x );
		}
	}
	$out[] = '</channel>';
	$out[] = '</rss>';
	return implode( "\n", $out ) . "\n";
}
