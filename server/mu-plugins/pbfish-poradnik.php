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
		echo '<p class="description">Artykuł pojawi się w ramce „Z poradnika” na kartach produktów i stronach tych kategorii (max 2 artykuły na produkcie, 3 w kategorii – najnowsze). Nic nie zaznaczone = nigdzie.</p>';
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
function pbfish_poradnik_dla( array $kat_ids, $ile ) {
	$kat_ids = array_values( array_unique( array_filter( array_map( 'intval', $kat_ids ) ) ) );
	if ( ! $kat_ids ) return array();
	$wynik = array();
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 30, 'meta_key' => PBFISH_PORADNIK_META, 'meta_compare' => 'EXISTS' ) ) as $p ) {
		$k = array_map( 'intval', (array) get_post_meta( $p->ID, PBFISH_PORADNIK_META, true ) );
		if ( array_intersect( $k, $kat_ids ) ) $wynik[] = $p;
		if ( count( $wynik ) >= $ile ) break;
	}
	return $wynik;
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
	return $html . pbfish_poradnik_html( pbfish_poradnik_dla( $product->get_category_ids(), 2 ) );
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
