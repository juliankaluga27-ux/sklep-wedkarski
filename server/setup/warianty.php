<?php
/**
 * Łączenie przynęt w produkty z wariantem wagi (gramatury).
 * Uruchamiane przez server/apply.sh:  wp eval-file /setup/warianty.php
 *
 * Zasada (decyzja właściciela 2026-12-01): każdy KOLOR to osobny produkt (kafelek na liście),
 * a WAGA to wariant do wyboru. Grupujemy proste produkty z kategorii przynęt o tym samym
 * modelu (pa_model) i kolorze (pa_kolor), jeśli mają różne wagi (pa_waga).
 *
 * Idempotentne: po połączeniu proste produkty znikają; nowy prosty produkt z tym samym modelem
 * i kolorem (np. po imporcie CSV) zostanie dopisany jako kolejny wariant istniejącego produktu.
 * Stare adresy produktów przekierowują na nowy (_wp_old_slug).
 */

$KATEGORIE = array( 'balansowki', 'blachy-podlodowe', 'przynety-vib' );
$WZOR      = '/\s(\d+(?:,\d+)?)\s?g\s*\/\s*(\d+(?:,\d+)?)\s?mm/u'; // " 7 g / 49,2 mm" w nazwie

function pbw( $m ) { WP_CLI::log( '  ' . $m ); }
function pbw_num( $s ) { return (float) str_replace( ',', '.', $s ); }
function pbw_term( $tax, $name ) {
	$t = get_term_by( 'name', $name, $tax );
	if ( ! $t ) { $r = wp_insert_term( $name, $tax ); $t = get_term( $r['term_id'], $tax ); }
	return $t;
}

WP_CLI::log( '== Warianty wagi' );

// Przyciski zamiast listy rozwijanej (Flatsome Swatches) dla atrybutu Waga.
set_theme_mod( 'swatches', 1 );
$waga_id = wc_attribute_taxonomy_id_by_name( 'pa_waga' );
if ( $waga_id ) {
	$a = wc_get_attribute( $waga_id );
	if ( $a && $a->type !== 'ux_label' ) {
		wc_update_attribute( $waga_id, array( 'name' => $a->name, 'slug' => 'waga', 'type' => 'ux_label', 'order_by' => $a->order_by, 'has_archives' => $a->has_archives ) );
		pbw( 'atrybut Waga: przyciski' );
	}
}

// Waga i długość sortowane liczbowo (4 g, 7 g, 11 g zamiast 11 g, 4 g, 7 g) - przyciski i filtry.
foreach ( array( 'waga', 'dlugosc' ) as $slug ) {
	$id = wc_attribute_taxonomy_id_by_name( 'pa_' . $slug );
	$a  = $id ? wc_get_attribute( $id ) : null;
	if ( $a && $a->order_by !== 'name_num' ) {
		wc_update_attribute( $id, array( 'name' => $a->name, 'slug' => $slug, 'type' => $a->type, 'order_by' => 'name_num', 'has_archives' => $a->has_archives ) );
		pbw( "atrybut $slug: sortowanie liczbowe" );
	}
}

// Istniejące produkty z wariantami (klucz model|kolor).
$istniejace = array();
// Klucz z kodów (slugów) atrybutów - nie zmienia się po nadaniu kolorom czytelnych nazw (kolory.php).
function pbw_klucz( $id ) {
	$m = wc_get_product_terms( $id, 'pa_model' );
	$k = wc_get_product_terms( $id, 'pa_kolor' );
	return ( $m && $k ) ? $m[0]->slug . '|' . $k[0]->slug : '';
}
foreach ( wc_get_products( array( 'type' => 'variable', 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $v ) {
	if ( ! $v->get_meta( '_pb_wariant_klucz' ) ) continue;
	$k = pbw_klucz( $v->get_id() );
	if ( $k ) $istniejace[ $k ] = $v;
}

// Grupowanie prostych produktów.
$grupy = array();
foreach ( wc_get_products( array( 'type' => 'simple', 'limit' => -1, 'status' => 'publish', 'category' => $KATEGORIE ) ) as $p ) {
	$klucz = pbw_klucz( $p->get_id() );
	if ( $klucz === '' || $p->get_attribute( 'pa_waga' ) === '' ) continue;
	$grupy[ $klucz ][] = $p;
}

foreach ( $grupy as $klucz => $produkty ) {
	$rodzic = $istniejace[ $klucz ] ?? null;
	if ( ! $rodzic && count( $produkty ) < 2 ) continue; // jedna waga - zostaje produktem prostym
	usort( $produkty, function ( $a, $b ) { return pbw_num( $a->get_attribute( 'pa_waga' ) ) <=> pbw_num( $b->get_attribute( 'pa_waga' ) ); } );
	$pierwszy = $produkty[0];

	// Warianty (istniejące + nowe), posortowane po wadze.
	$warianty = array();
	if ( $rodzic ) {
		foreach ( $rodzic->get_children() as $cid ) {
			$c = wc_get_product( $cid );
			$warianty[] = array( 'waga' => $c->get_meta( '_pb_waga' ), 'dlugosc' => $c->get_meta( '_pb_dlugosc' ) );
		}
	}
	foreach ( $produkty as $p ) $warianty[] = array( 'waga' => $p->get_attribute( 'pa_waga' ), 'dlugosc' => $p->get_attribute( 'pa_dlugosc' ) );
	usort( $warianty, function ( $a, $b ) { return pbw_num( $a['waga'] ) <=> pbw_num( $b['waga'] ); } );
	$wagi     = array_values( array_unique( array_column( $warianty, 'waga' ) ) );
	$dlugosci = array_values( array_unique( array_filter( array_column( $warianty, 'dlugosc' ) ) ) );
	$rozmiary = array();
	foreach ( $warianty as $w ) $rozmiary[ $w['waga'] ] = '<strong>' . $w['waga'] . ( $w['dlugosc'] ? ' / ' . $w['dlugosc'] : '' ) . '</strong>';
	$rozmiary_txt = implode( ' lub ', array_values( $rozmiary ) );

	// Treść rodzica na podstawie pierwszego (najlżejszego) produktu: bez wagi w nazwie,
	// w opisie wszystkie rozmiary.
	$nazwa = trim( preg_replace( $WZOR, '', $pierwszy->get_name(), 1 ) );
	$opis  = $pierwszy->get_description();
	$opis  = preg_replace( '/<h2>.*?<\/h2>/u', '<h2>' . esc_html( $nazwa ) . '</h2>', $opis, 1 );
	$opis  = preg_replace( '/Wersja <strong>[^<]+<\/strong>/u', 'Do wyboru: ' . $rozmiary_txt, $opis, 1 );
	$opis  = preg_replace( '/(<strong>Waga<\/strong><\/td><td>)[^<]*/u', '${1}' . implode( ' / ', $wagi ), $opis, 1 );
	$opis  = preg_replace( '/(<strong>Długość<\/strong><\/td><td>)[^<]*/u', '${1}' . implode( ' / ', $dlugosci ), $opis, 1 );
	$krotki = trim( preg_replace( $WZOR, '', $pierwszy->get_short_description(), 1 ) );

	if ( ! $rodzic ) {
		$rodzic = new WC_Product_Variable();
		$rodzic->set_status( 'publish' );
		$rodzic->set_category_ids( $pierwszy->get_category_ids() );
		$rodzic->set_image_id( $pierwszy->get_image_id() );
		$rodzic->update_meta_data( '_pb_wariant_klucz', $klucz );
		$nowy = true;
	} else {
		$nowy = false;
	}
	$rodzic->set_name( $nazwa );
	$rodzic->set_description( $opis );
	$rodzic->set_short_description( $krotki );

	// Atrybuty: Waga = wariant; pozostałe (marka, model, kolor, metoda, długości) do filtrów i parametrów.
	$attrs = array();
	$poz   = 0;
	foreach ( $pierwszy->get_attributes() as $tax => $a ) {
		if ( ! $a->is_taxonomy() ) continue;
		$na = new WC_Product_Attribute();
		$na->set_id( $a->get_id() );
		$na->set_name( $tax );
		$na->set_position( $poz++ );
		$na->set_visible( true );
		if ( $tax === 'pa_waga' ) {
			$na->set_options( array_map( function ( $w ) { return pbw_term( 'pa_waga', $w )->term_id; }, $wagi ) );
			$na->set_variation( true );
		} elseif ( $tax === 'pa_dlugosc' ) {
			$na->set_options( array_map( function ( $d ) { return pbw_term( 'pa_dlugosc', $d )->term_id; }, $dlugosci ) );
			$na->set_variation( false );
		} else {
			$na->set_options( $a->get_options() );
			$na->set_variation( false );
		}
		$attrs[ $tax ] = $na;
	}
	$rodzic->set_attributes( $attrs );
	// Nowy rodzic przejmuje z pierwszego produktu: własne SEO (≤ 60 znaków, jeśli było), przedsprzedaż i podtytuł (2026-12-10).
	// _pb_seo_wlasne = SEO nie jest potem nadpisywane nazwą przy kolejnych uruchomieniach.
	if ( $nowy ) {
		foreach ( array( '_pb_wysylka_dni', '_pb_podtytul', '_pb_paczka' ) as $mk ) if ( '' !== (string) $pierwszy->get_meta( $mk ) ) $rodzic->update_meta_data( $mk, $pierwszy->get_meta( $mk ) );
		$st = (string) $pierwszy->get_meta( 'rank_math_title' );
		if ( $st !== '' && $st !== $pierwszy->get_name() && mb_strlen( $st ) <= 60 ) {
			$rodzic->update_meta_data( '_pb_seo_wlasne', 1 );
			$rodzic->update_meta_data( 'rank_math_title', $st );
			$rodzic->update_meta_data( 'rank_math_description', $pierwszy->get_meta( 'rank_math_description' ) );
		}
	}
	if ( ! $rodzic->get_meta( '_pb_seo_wlasne' ) ) {
		$rodzic->update_meta_data( 'rank_math_title', $nazwa );
		$rodzic->update_meta_data( 'rank_math_description', $krotki );
	}
	$rodzic->update_meta_data( 'rank_math_focus_keyword', $pierwszy->get_meta( 'rank_math_focus_keyword' ) );
	$rid = $rodzic->save();

	// Galeria rodzica: zdjęcia wszystkich wariantów (bez powtórzeń).
	$galeria = array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $rid, '_product_image_gallery', true ) ) ) );

	foreach ( $produkty as $p ) {
		$waga = $p->get_attribute( 'pa_waga' );
		$t    = pbw_term( 'pa_waga', $waga );
		$sku  = $p->get_sku();
		$stare_slugi = array_merge( array( $p->get_slug() ), get_post_meta( $p->get_id(), '_wp_old_slug' ) );
		$obraz = $p->get_image_id();
		$cena  = $p->get_regular_price();
		$promo = $p->get_sale_price();
		$stan  = $p->get_stock_status();
		$manage = $p->get_manage_stock();
		$ilosc = $p->get_stock_quantity();
		$waga_wysylki = $p->get_weight();
		$dl    = $p->get_attribute( 'pa_dlugosc' );
		foreach ( $p->get_gallery_image_ids() as $g ) $galeria[] = (int) $g;
		if ( $obraz && $obraz != $rodzic->get_image_id() ) $galeria[] = (int) $obraz;

		// Najpierw usuwamy prosty produkt (zwalnia SKU), potem tworzymy wariant.
		wp_delete_post( $p->get_id(), true );

		$v = new WC_Product_Variation();
		$v->set_parent_id( $rid );
		$v->set_attributes( array( 'pa_waga' => $t->slug ) );
		$v->set_sku( $sku );
		$v->set_regular_price( $cena );
		if ( $promo !== '' ) $v->set_sale_price( $promo );
		$v->set_image_id( $obraz );
		$v->set_manage_stock( $manage );
		if ( $manage ) $v->set_stock_quantity( $ilosc );
		$v->set_stock_status( $stan );
		if ( $waga_wysylki ) $v->set_weight( $waga_wysylki );
		$v->update_meta_data( '_pb_waga', $waga );
		$v->update_meta_data( '_pb_dlugosc', $dl );
		$v->save();
		foreach ( array_unique( array_filter( $stare_slugi ) ) as $s ) add_post_meta( $rid, '_wp_old_slug', $s );
		pbw( sprintf( '%s: wariant %s (%s, %s zł)', $nazwa, $waga, $sku, $cena ) );
	}

	update_post_meta( $rid, '_product_image_gallery', implode( ',', array_unique( array_filter( $galeria ) ) ) );
	$rodzic = wc_get_product( $rid );
	$rodzic->set_default_attributes( array( 'pa_waga' => pbw_term( 'pa_waga', $wagi[0] )->slug ) ); // domyślnie najlżejsza
	$rodzic->save();
	WC_Product_Variable::sync( $rid );
	wc_delete_product_transients( $rid );
	pbw( ( $nowy ? 'utworzono' : 'uzupełniono' ) . " produkt z wariantami: $nazwa (#$rid)" );
}

WP_CLI::success( 'Warianty wagi gotowe.' );
