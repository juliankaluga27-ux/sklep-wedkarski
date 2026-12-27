<?php
/**
 * Plugin Name: PB Fish – „Z poradnika” przy produktach i kategoriach
 * Description: Artykuł pokazuje się tylko przy kategoriach zaznaczonych w jego edycji (ramka „Pokaż przy kategoriach produktów”).
 *              Karta produktu: max 2 artykuły (pod opisem), strona kategorii/marki: max 3 (nad opisem kategorii). Wersja 2026-12-05.
 */
defined( 'ABSPATH' ) || exit;

const PBFISH_PORADNIK_META = '_pb_kategorie_produktow';

// ---------- Edycja artykułu: wybór kategorii produktów ----------
add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'pb-poradnik-kat', 'Pokaż przy kategoriach produktów', function ( $post ) {
		$wyb = array_map( 'intval', (array) get_post_meta( $post->ID, PBFISH_PORADNIK_META, true ) );
		echo '<p class="description">Artykuł pojawi się w ramce „Z poradnika” na kartach produktów i stronach tych kategorii (na produkcie 1 artykuł – nie przy produktach z filmem; w kategorii max 3 – najnowsze). Nic nie zaznaczone = nigdzie.</p>';
		foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0 ) ) as $g ) {
			if ( 'uncategorized' === $g->slug || 'bez-kategorii' === $g->slug ) continue;
			echo '<p style="margin:8px 0 2px"><b>' . esc_html( $g->name ) . '</b></p>';
			foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => $g->term_id ) ) as $t ) {
				echo '<label style="display:block"><input type="checkbox" name="pb_kat[]" value="' . (int) $t->term_id . '"' . checked( in_array( (int) $t->term_id, $wyb, true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
			}
		}
		wp_nonce_field( 'pb_kat_' . $post->ID, 'pb_kat_nonce' );
	}, 'post', 'side' );
} );
add_action( 'save_post_post', function ( $id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( empty( $_POST['pb_kat_nonce'] ) || ! wp_verify_nonce( $_POST['pb_kat_nonce'], 'pb_kat_' . $id ) || ! current_user_can( 'edit_post', $id ) ) return;
	update_post_meta( $id, PBFISH_PORADNIK_META, array_values( array_map( 'intval', (array) ( $_POST['pb_kat'] ?? array() ) ) ) );
} );

// ---------- Wybór artykułów dla zestawu kategorii ----------
function pbfish_poradnik_dla( array $kat_ids, $ile, $produkt = null ) {
	$kat_ids = array_values( array_unique( array_filter( array_map( 'intval', $kat_ids ) ) ) );
	if ( ! $kat_ids ) return array();
	$wynik = array();
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 30, 'meta_key' => PBFISH_PORADNIK_META, 'meta_compare' => 'EXISTS' ) ) as $p ) {
		$k = array_map( 'intval', (array) get_post_meta( $p->ID, PBFISH_PORADNIK_META, true ) );
		if ( array_intersect( $k, $kat_ids ) ) $wynik[] = $p;
	}
	// 2026-12-22: na karcie produktu najpierw artykuły, które opisują TEN produkt (karta [pb_produkt] lub link),
	// potem najnowsze (np. karty S-Spot zachowują porównanie S-Spot mimo nowszego ogólnego artykułu o wędkach)
	if ( $produkt instanceof WC_Product ) {
		$id = $produkt->get_id(); $sku = $produkt->get_sku(); $url = get_permalink( $id );
		$o_nim = function ( $p ) use ( $id, $sku, $url ) {
			$c = $p->post_content;
			return false !== strpos( $c, 'id="' . $id . '"' ) || ( $sku && false !== strpos( $c, 'sku="' . $sku . '"' ) ) || ( $url && false !== strpos( $c, $url ) );
		};
		// 2026-12-27: wśród opisujących najpierw artykuł, którego fraza główna zaczyna się od słowa z nazwy produktu
		// (kiwok → „Kiwok do wędki podlodowej”, a nie ogólny „Sprzęt podlodowy”, który też ma kartę kiwoka)
		$nazwa = mb_strtolower( $produkt->get_name() );
		$temat = function ( $p ) use ( $nazwa ) {
			$w = strtok( mb_strtolower( (string) get_post_meta( $p->ID, 'rank_math_focus_keyword', true ) ), ' ,' );
			return $w && mb_strlen( $w ) > 3 && false !== mb_strpos( $nazwa, $w );
		};
		$opis = array_values( array_filter( $wynik, $o_nim ) );
		usort( $opis, function ( $a, $b ) use ( $temat ) { return (int) $temat( $b ) - (int) $temat( $a ); } ); // usort w PHP 8 jest stabilny
		$wynik = array_merge( $opis, array_filter( $wynik, function ( $p ) use ( $o_nim ) { return ! $o_nim( $p ); } ) );
	}
	return array_slice( array_values( $wynik ), 0, $ile );
}
function pbfish_poradnik_html( array $posty ) {
	if ( ! $posty ) return '';
	$h = '<aside class="pb-por"><div class="pb-por-t">Z poradnika PB Fish</div><ul>';
	foreach ( $posty as $p ) {
		$img = get_the_post_thumbnail( $p, array( 120, 80 ), array( 'loading' => 'lazy', 'alt' => '' ) );
		$h .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . ( $img ? '<span class="pb-por-i">' . $img . '</span>' : '' ) . '<span class="pb-por-n">' . esc_html( get_the_title( $p ) ) . '</span><span class="pb-por-c">Czytaj →</span></a></li>';
	}
	return $h . '</ul></aside>';
}

// Karta produktu: pod opisem (po sekcji „Pasuje do tego produktu”), max 2
add_filter( 'the_content', function ( $html ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! in_the_loop() ) return $html;
	global $product;
	if ( ! $product instanceof WC_Product ) return $html;
	// 2026-12-11 (właściciel: strona za długa): produkt z filmem ma już link „Cały poradnik” – bez ramki; bez filmu – 1 artykuł
	if ( function_exists( 'pbfish_wideo_produktu' ) && pbfish_wideo_produktu( $product ) ) return $html;
	return $html . pbfish_poradnik_html( pbfish_poradnik_dla( $product->get_category_ids(), 1, $product ) );
}, 30 );

// Kategoria / marka: nad opisem kategorii (pod produktami), max 3
add_action( 'woocommerce_after_shop_loop', function () {
	if ( is_product_category() ) $ids = array( get_queried_object_id() );
	elseif ( is_tax( 'product_brand' ) ) { $ids = array(); foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'return' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'product_brand', 'terms' => get_queried_object_id() ) ) ) ) as $pid ) $ids = array_merge( $ids, wc_get_product_cat_ids( $pid ) ); }
	else return;
	echo pbfish_poradnik_html( pbfish_poradnik_dla( $ids, 3 ) );
}, 25 );

add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_woocommerce' ) || ! ( is_product() || is_product_category() || is_tax( 'product_brand' ) ) ) return; ?>
<style>
.pb-por { margin:22px 0 8px; }
.pb-por-t { font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:#e07a1f; margin-bottom:8px; }
.pb-por ul { list-style:none; margin:0 !important; padding:0 !important; display:grid; gap:8px; }
.pb-por li { margin:0 !important; list-style:none; } .pb-por a { display:flex; align-items:center; gap:12px; padding:8px 12px 8px 8px; border:1px solid #e3e9ee; border-radius:8px; background:#fff; color:#13303d; }
.pb-por a:hover { border-color:#0b4f6c; } .pb-por-i img { width:72px; height:48px; object-fit:cover; border-radius:5px; display:block; }
.pb-por-n { flex:1; font-weight:600; font-size:15px; line-height:1.35; } .pb-por-c { font-size:13px; color:#0b4f6c; white-space:nowrap; }
@media (max-width:549px){ .pb-por-c { display:none; } }
</style>
<?php } );

// ---------- Karta produktu w artykule: [pb_produkt id="103"] lub [pb_produkt sku="BL-TA07SR"] ----------
// Zdjęcie, krótka nazwa, aktualna cena i przycisk – zawsze aktualne (cena/stan z bazy).
add_shortcode( 'pb_produkt', function ( $a ) {
	$a = shortcode_atts( array( 'id' => 0, 'sku' => '' ), $a );
	$id = $a['sku'] ? wc_get_product_id_by_sku( $a['sku'] ) : (int) $a['id'];
	$p = $id ? wc_get_product( $id ) : null;
	if ( ! $p || 'publish' !== $p->get_status() ) return '';
	$url   = $p->get_permalink();
	$nazwa = preg_split( '/\s+[–-]\s+/u', $p->get_name(), 2 )[0];
	$img   = $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => $nazwa ) );
	$cena  = $p->is_type( 'variable' ) ? 'od ' . wc_price( $p->get_variation_price( 'min', true ) ) : wc_price( wc_get_price_to_display( $p ) );
	$stan  = $p->is_in_stock() ? '' : ' <span class="pb-pa-brak">chwilowo niedostępny</span>';
	return '<figure class="pb-pa"><a class="pb-pa-i" href="' . esc_url( $url ) . '">' . $img . '</a><figcaption><a class="pb-pa-n" href="' . esc_url( $url ) . '">' . esc_html( $nazwa ) . '</a>'
		. '<span class="pb-pa-c">' . $cena . $stan . '</span><a class="pb-pa-b" href="' . esc_url( $url ) . '">Zobacz w sklepie →</a></figcaption></figure>';
} );
add_action( 'wp_head', function () {
	if ( ! is_singular( 'post' ) ) return; ?>
<style>
.pb-pa { display:flex; align-items:center; gap:16px; max-width:560px; margin:18px 0 26px; padding:12px; border:1px solid #e3e9ee; border-radius:10px; background:#f8fafb; }
.pb-pa-i img { width:110px; height:110px; object-fit:contain; background:#fff; border-radius:8px; display:block; }
.pb-pa figcaption { display:flex; flex-direction:column; gap:4px; font-size:15px; }
.pb-pa-n { font-weight:700; color:#13303d; line-height:1.3; } .pb-pa-c { color:#13303d; font-weight:600; } .pb-pa-brak { color:#b11d1d; font-weight:400; font-size:13px; }
.pb-pa-b { color:#e07a1f; font-weight:600; font-size:14px; }
@media (max-width:549px){ .pb-pa-i img { width:84px; height:84px; } }
</style>
<?php } );

// ===== Film YouTube w artykule (2026-12-07) =====
// [pb_wideo id="ID_YT" tytul="…" opis="…" data="RRRR-MM-DD" czas="PT1M17S"]podpis HTML[/pb_wideo]
// Pionowy odtwarzacz 9:16 (max 360 px) + dane VideoObject dla Google (filtr rank_math/json_ld, z treści wpisu).
function pbfish_wideo_atrybuty( $a ) {
	return shortcode_atts( array( 'id' => '', 'plik' => '', 'obraz' => '', 'tytul' => '', 'opis' => '', 'data' => '', 'czas' => '' ), $a );
}
add_shortcode( 'pb_wideo', function ( $a, $podpis = '' ) {
	$a = pbfish_wideo_atrybuty( $a );
	// Film z własnego serwera (2026-12-18): [pb_wideo plik="https://pbfish.pl/…mp4" obraz="…jpg" …] – bez YouTube
	if ( $a['plik'] && 0 === strpos( $a['plik'], home_url( '/' ) ) ) {
		return '<figure class="pb-wideo"><div class="pb-wideo-r"><video src="' . esc_url( $a['plik'] ) . '"' . ( $a['obraz'] ? ' poster="' . esc_url( $a['obraz'] ) . '"' : '' )
			. ' controls playsinline preload="none" title="' . esc_attr( $a['tytul'] ) . '"></video></div>'
			. ( $podpis ? '<figcaption>' . wp_kses_post( do_shortcode( $podpis ) ) . '</figcaption>' : '' ) . '</figure>';
	}
	if ( ! preg_match( '/^[\w-]{6,20}$/', $a['id'] ) ) return '';
	return '<figure class="pb-wideo"><div class="pb-wideo-r"><iframe src="https://www.youtube.com/embed/' . esc_attr( $a['id'] ) . '" title="' . esc_attr( $a['tytul'] ) . '" loading="lazy"'
		. ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>'
		. ( $podpis ? '<figcaption>' . wp_kses_post( do_shortcode( $podpis ) ) . '</figcaption>' : '' ) . '</figure>';
} );
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_singular( 'post' ) ) return $data;
	$tresc = get_post_field( 'post_content', get_queried_object_id() );
	if ( ! preg_match_all( '/\[pb_wideo\s([^\]]*)\]/', $tresc, $m ) ) return $data;
	foreach ( $m[1] as $n => $atr ) {
		$a = pbfish_wideo_atrybuty( shortcode_parse_atts( $atr ) );
		if ( $a['plik'] ) {
			$data[ 'pbWideo' . $n ] = array_filter( array( '@type' => 'VideoObject', '@id' => get_permalink() . '#wideo-' . $n, 'name' => $a['tytul'], 'description' => $a['opis'] ?: $a['tytul'],
				'thumbnailUrl' => $a['obraz'] ? array( $a['obraz'] ) : null, 'uploadDate' => $a['data'] ? $a['data'] . 'T12:00:00+01:00' : get_the_date( 'c' ),
				'contentUrl' => $a['plik'], 'duration' => $a['czas'] ?: null, 'inLanguage' => 'pl-PL', 'isPartOf' => array( '@id' => get_permalink() . '#webpage' ) ) );
			continue;
		}
		if ( ! $a['id'] ) continue;
		$v = array( '@type' => 'VideoObject', '@id' => get_permalink() . '#wideo-' . $a['id'], 'name' => $a['tytul'], 'description' => $a['opis'] ?: $a['tytul'],
			'thumbnailUrl' => array( 'https://i.ytimg.com/vi/' . $a['id'] . '/hqdefault.jpg' ), 'uploadDate' => $a['data'] ? $a['data'] . 'T12:00:00+01:00' : get_the_date( 'c' ),
			'embedUrl' => 'https://www.youtube.com/embed/' . $a['id'], 'contentUrl' => 'https://www.youtube.com/shorts/' . $a['id'], 'inLanguage' => 'pl-PL',
			'isPartOf' => array( '@id' => get_permalink() . '#webpage' ) );
		if ( $a['czas'] ) $v['duration'] = $a['czas'];
		$data[ 'pbWideo' . $n ] = $v;
	}
	return $data;
}, 20 );
add_action( 'wp_head', function () {
	if ( ! is_singular( 'post' ) || ! has_shortcode( get_post_field( 'post_content', get_queried_object_id() ), 'pb_wideo' ) ) return; ?>
<style>
.pb-wideo { max-width:360px; margin:22px auto 28px; text-align:center; }
.pb-wideo-r { position:relative; width:100%; aspect-ratio:9/16; border-radius:12px; overflow:hidden; background:#0b4f6c; }
.pb-wideo-r iframe, .pb-wideo-r video { position:absolute; inset:0; width:100%; height:100%; border:0; object-fit:cover; }
.pb-wideo figcaption { font-size:14px; line-height:1.5; color:#5d6f78; margin-top:10px; }
.pb-wideo figcaption a { color:#0b4f6c; font-weight:600; }
</style>
<?php } );

// ===== Film na kartach produktów wg kategorii (2026-12-07, próba) =====
// Zwarta ramka pod opisem (przed „Pasuje do tego produktu”): miniatura + tytuł; odtwarzacz YouTube ładuje się dopiero po kliknięciu.
function pbfish_wideo_produktu( $product ) {
	$FILMY = array(
		'balansowki' => array( 'id' => 'tteXSTCE-KI', 'tytul' => 'Jak łowić na balansówkę – film (77 s)', 'czas' => 'PT1M16S', 'data' => '2026-12-07',
			'nazwa' => 'Balansówki na okonia – jak łowić spod lodu? Poradnik w 77 sekund',
			'opis' => 'Animowany poradnik: budowa balansówki, praca po łuku i ósemce, dobór lżejszej balansówki przy spadzie dna, prowadzenie szczytówką i sprawdzanie coraz wyższych partii wody.',
			'artykul' => '/balansowki-na-okonia/', 'krotko' => 'Praca po łuku i ósemce, prowadzenie szczytówką.', 'link' => 'Cały poradnik: balansówki na okonia →' ),
		'blachy-podlodowe' => array( 'id' => 'c3l66cfP5ls', 'tytul' => 'Jak łowić na blaszkę – film (70 s)', 'czas' => 'PT1M10S', 'data' => '2026-12-10',
			'nazwa' => 'Blaszki podlodowe na okonia – jak łowić spod lodu? Poradnik w 70 sekund',
			'opis' => 'Animowany poradnik: różnica między blaszką a balansówką, wpływ kształtu na opad, kolory srebro–złoto–miedź, prowadzenie podbicie–opad–pauza, branie i zacięcie, sprawdzanie wyższych partii wody.',
			'artykul' => '/blachy-podlodowe-na-okonia/', 'krotko' => 'Kształt a opad, podbicie – opad – pauza, kiedy zacinać.', 'link' => 'Cały poradnik: blaszki podlodowe na okonia →' ),
	);
	foreach ( $FILMY as $kat => $f ) if ( has_term( $kat, 'product_cat', $product->get_id() ) ) return $f;
	return null;
}
add_filter( 'the_content', function ( $html ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! in_the_loop() ) return $html;
	global $product;
	if ( ! $product instanceof WC_Product || ! ( $f = pbfish_wideo_produktu( $product ) ) ) return $html;
	$id = esc_attr( $f['id'] );
	return $html . '<section class="pb-pwid"><button type="button" class="pb-pwid-b" data-yt="' . $id . '" aria-label="Odtwórz film: ' . esc_attr( $f['tytul'] ) . '">'
		. '<span class="pb-pwid-m"><img src="https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg" alt="" loading="lazy" width="90" height="160"><span class="pb-pwid-p">▶</span></span>'
		. '<span class="pb-pwid-t"><strong>' . esc_html( $f['tytul'] ) . '</strong><span>' . esc_html( $f['krotko'] ?? '' ) . ' Kliknij, aby obejrzeć.</span></span></button>'
		. '<a class="pb-pwid-a" href="' . esc_url( home_url( $f['artykul'] ) ) . '">' . esc_html( $f['link'] ?? 'Cały poradnik →' ) . '</a></section>';
}, 9 );
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return $data;
	$p = wc_get_product( get_queried_object_id() );
	if ( ! $p || ! ( $f = pbfish_wideo_produktu( $p ) ) ) return $data;
	$data['pbWideoProdukt'] = array( '@type' => 'VideoObject', '@id' => get_permalink( $p->get_id() ) . '#wideo-' . $f['id'], 'name' => $f['nazwa'], 'description' => $f['opis'],
		'thumbnailUrl' => array( 'https://i.ytimg.com/vi/' . $f['id'] . '/hqdefault.jpg' ), 'uploadDate' => $f['data'] . 'T12:00:00+01:00', 'duration' => $f['czas'],
		'embedUrl' => 'https://www.youtube.com/embed/' . $f['id'], 'contentUrl' => 'https://www.youtube.com/shorts/' . $f['id'], 'inLanguage' => 'pl-PL' );
	return $data;
}, 20 );
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
	$p = wc_get_product( get_queried_object_id() );
	if ( ! $p || ! pbfish_wideo_produktu( $p ) ) return; ?>
<style>
.pb-pwid { max-width:560px; margin:22px 0; }
.pb-pwid-b { display:flex; align-items:center; gap:14px; width:100%; padding:10px; margin:0; border:1px solid #e3e9ee; border-radius:10px; background:#f8fafb; text-align:left; cursor:pointer; text-transform:none; letter-spacing:0; font-weight:400; line-height:1.4; min-height:0; }
.pb-pwid-b:hover { border-color:#0b4f6c; }
.pb-pwid-m { position:relative; flex:0 0 72px; width:72px; height:128px; border-radius:8px; overflow:hidden; background:#0b4f6c; }
.pb-pwid-m img { width:100%; height:100%; object-fit:cover; display:block; }
.pb-pwid-p { position:absolute; inset:0; margin:auto; width:34px; height:34px; border-radius:50%; background:rgba(224,122,31,.95); color:#fff; font-size:15px; line-height:34px; text-align:center; padding-left:3px; }
.pb-pwid-t { display:flex; flex-direction:column; gap:4px; font-size:14px; color:#5d6f78; } .pb-pwid-t strong { font-size:16px; color:#13303d; }
.pb-pwid-a { display:inline-block; margin-top:8px; font-size:14px; font-weight:600; color:#0b4f6c; }
.pb-pwid-v { position:relative; width:100%; max-width:320px; aspect-ratio:9/16; margin:0 auto; border-radius:12px; overflow:hidden; background:#000; }
.pb-pwid-v iframe { position:absolute; inset:0; width:100%; height:100%; border:0; }
</style>
<script>
document.addEventListener('click', function (e) {
	var b = e.target.closest && e.target.closest('.pb-pwid-b'); if (!b) return;
	var v = document.createElement('div'); v.className = 'pb-pwid-v';
	v.innerHTML = '<iframe src="https://www.youtube.com/embed/' + b.getAttribute('data-yt') + '?autoplay=1&playsinline=1" title="Film" allow="autoplay; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>';
	b.replaceWith(v);
});
</script>
<?php } );

// ===== Ramka autora pod artykułem (2026-12-10): „PB Fish” + ikona okonia (favicon) + krótki opis zamiast pustego autora
// i szarej ikony z Gravatara (który przy okazji nie dostaje już zapytań – RODO). Stopka „Ten wpis został opublikowany w…” wyłączona (design.php).
function pbfish_por_autor() { return is_singular( 'post' ) && ! is_admin(); }
add_filter( 'the_author', function ( $n ) { return pbfish_por_autor() ? 'PB Fish' : $n; } );
add_filter( 'get_the_author_display_name', function ( $n ) { return pbfish_por_autor() ? 'PB Fish' : $n; } );
add_filter( 'get_the_author_description', function ( $d ) {
	return pbfish_por_autor() ? 'Sklep z przynętami i sprzętem do wędkarstwa podlodowego na okonia – balansówki, blaszki, cykady VIB i wędki Iron Wolf oraz Larus. Piszemy o tym, czym sami łowimy spod lodu. <a href="' . esc_url( home_url( '/poradnik/' ) ) . '">Więcej poradników</a> · <a href="' . esc_url( home_url( '/sklep/' ) ) . '">Sklep</a><span class="pb-podpis">Autor: Kamil, PB Fish</span>' : $d;
} );
add_filter( 'pre_get_avatar_data', function ( $a ) {
	if ( pbfish_por_autor() ) { $a['url'] = home_url( '/favicon-192.png' ); $a['found_avatar'] = true; }
	return $a;
} );
add_filter( 'author_link', function ( $l ) { return pbfish_por_autor() ? home_url( '/o-nas/' ) : $l; } );
add_action( 'wp_head', function () { if ( pbfish_por_autor() ) echo '<style>.entry-author .avatar{border-radius:50%;background:#fff;border:1px solid #e3e9ee;padding:4px}.entry-author .author-desc a{color:#0b4f6c;font-weight:600}.entry-author .pb-podpis{display:block;margin-top:8px;font-style:italic;color:#13303d;font-weight:600}</style>'; } );
