<?php
/**
 * SEO (Rank Math) i poradnik. Uruchamiane przez server/apply.sh:  wp eval-file /setup/seo.php
 * Indeksowanie całej strony (blog_public) włączamy dopiero przy starcie sklepu - tu go nie ruszamy.
 */
function pbs2( $m ) { WP_CLI::log( '  ' . $m ); }
WP_CLI::log( '== SEO (Rank Math)' );

if ( defined( 'RANK_MATH_VERSION' ) ) {
	// Moduły: mapa strony, dane strukturalne (Product, BreadcrumbList), WooCommerce, analiza SEO, licznik linków.
	update_option( 'rank_math_modules', array( 'sitemap', 'rich-snippet', 'woocommerce', 'seo-analysis', 'link-counter', 'redirections', '404-monitor' ) );
	update_option( 'rank_math_wizard_completed', true );
	update_option( 'rank_math_registration_skip', true );

	$g = get_option( 'rank-math-options-general', array() );
	$g['breadcrumbs']            = 'on';       // BreadcrumbList w danych dla Google (wyświetla Flatsome)
	$g['product_brand']          = 'pa_marka'; // marka w danych produktu
	$g['wc_remove_generator']    = 'on';
	$g['noindex_hidden_products']= 'on';
	$g['strip_category_base']    = 'off';
	update_option( 'rank-math-options-general', $g );

	$t = get_option( 'rank-math-options-titles', array() );
	$t['title_separator']              = '|';
	$t['pt_product_title']             = '%title% %sep% %sitename%';
	$t['pt_product_description']       = '%excerpt%';
	$t['tax_product_cat_title']        = '%term% – sklep wędkarski %sep% %sitename%';
	$t['tax_product_cat_description']  = '%term_description%';
	$t['pt_product_default_rich_snippet'] = 'product';
	$t['noindex_empty_taxonomies']     = 'on';
	$t['tax_product_tag_robots']       = array( 'noindex' );
	$t['tax_product_tag_custom_robots']= 'on';
	$t['social_url_facebook']          = 'https://www.facebook.com/pbfishpl'; // profil firmy w danych dla Google (sameAs) i og:article:publisher
	update_option( 'rank-math-options-titles', $t );

	$s = get_option( 'rank-math-options-sitemap', array() );
	$s['pt_product_sitemap'] = 'on'; $s['tax_product_cat_sitemap'] = 'on'; $s['tax_product_tag_sitemap'] = 'off';
	$s['pt_attachment_sitemap'] = 'off'; $s['include_images'] = 'on';
	update_option( 'rank-math-options-sitemap', $s );
	pbs2( 'Rank Math: moduły, tytuły, mapa strony, marka produktu' );
}

// Strona główna: tytuł i opis w Google (zamiast „Strona główna | PB Fish”)
$front = (int) get_option( 'page_on_front' );
if ( $front ) {
	update_post_meta( $front, 'rank_math_title', 'PB Fish – przynęty i wędki podlodowe na okonia | Sklep wędkarski' );
	update_post_meta( $front, 'rank_math_description', 'Sklep wędkarski PB Fish: balansówki, blachy podlodowe, cykady VIB i wędki podlodowe Iron Wolf na okonia. Wysyłka w 24 h, darmowa dostawa od 199 zł.' );
	update_post_meta( $front, 'rank_math_focus_keyword', 'przynęty podlodowe' );
	pbs2( 'strona główna: tytuł i opis SEO' );
}

// Kategorie bez własnego opisu (2026-12-07): tytuł i opis w Google (domyślnie opis = opis kategorii, tu go brak)
foreach ( array(
	'akcesoria-wedkarskie' => array( 'Akcesoria do wędkowania podlodowego – pudełka, noże do świdrów | PB Fish',
		'Akcesoria podlodowe PB Fish: pudełka na balansówki, blachy i mormyszki oraz noże do świdrów 130 mm. Wysyłka w 24 h, darmowa dostawa od 199 zł.' ),
	// 2026-12-11 (analiza GSC): tytuły z frazą + marki; adresy bez zmian
	'wedki-podlodowe'      => array( 'Wędki podlodowe na okonia – Larus i Iron Wolf | PB Fish',
		'Wędki podlodowe na okonia litewskich marek Larus i Iron Wolf – do mormyszki, balansówek, blach i cykad. Wysyłka w 24 h, darmowa dostawa od 199 zł.' ),
	'wedki-larus'          => array( 'Wędki podlodowe Larus – Snowflake, Ice Bee i Winter Catch | PB Fish',
		'Litewskie wędki podlodowe Larus na okonia: Snowflake 70SUL i 70XUL, Ice Bee 60UL, Winter Catch 60UL. Czułe szczytówki, wysyłka w 24 h.' ),
	'wedki-iron-wolf'      => array( 'Wędki podlodowe Iron Wolf na okonia | PB Fish',
		'Litewskie wędki podlodowe Iron Wolf na okonia: S-Spot, S2-Spot, Multi Ice, Muikko, Ice Doctor i inne. Do każdej przynęty, wysyłka w 24 h.' ),
	'balansowki'           => array( 'Balansówki na okonia – przynęty podlodowe | PB Fish', '' ),
	'zestawy-podlodowe'    => array( 'Zestawy podlodowe na okonia – wędka + przynęty | PB Fish',
		'Gotowe zestawy podlodowe na okonia: wędka Iron Wolf lub Larus z balansówkami, blachami i cykadą. Taniej niż osobno, darmowa dostawa.' ),
	'noze-do-swidrow'      => array( 'Noże do świdrów wędkarskich 130 mm – zapasowe ostrza | PB Fish',
		'Zapasowe noże do świdrów wędkarskich 130 mm, pasujące do Akara, Tonar i innych. Stal 55–60 HRC, śruby w zestawie. Wysyłka w 24 h.' ),
) as $slug => $seo ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' ); if ( ! $t ) continue;
	update_term_meta( $t->term_id, 'rank_math_title', $seo[0] );
	if ( '' !== $seo[1] ) update_term_meta( $t->term_id, 'rank_math_description', $seo[1] );
}
foreach ( array( 'wedki-larus' => array( 'Wędki podlodowe Larus', 'Larus', 'Snowflake, Ice Bee i Winter Catch – czułe szczytówki do blaszek, balansówek i delikatnych brań' ),
	'wedki-iron-wolf' => array( 'Wędki podlodowe Iron Wolf', 'Iron Wolf', 'od krótkich wędek do mormyszki po sztywne wędki do balansówek i cykad VIB' ) ) as $slug => list( $nazwa, $marka, $zakres ) ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' ); if ( ! $t ) continue;
	$opis = '<p>Litewskie wędki podlodowe ' . $marka . ' na okonia – ' . $zakres . '. Na Litwie łowi się spod lodu przez długie miesiące, a tamtejsze marki należą do najbardziej cenionych wśród wędkarzy podlodowych. Porównaj modele i wybierz wędkę do swojej przynęty – <a href="/kategoria/wedkarstwo-podlodowe/wedki-podlodowe/">wszystkie wędki podlodowe</a>, <a href="/marka/' . sanitize_title( $marka ) . '/">o marce ' . $marka . '</a>.</p>';
	if ( $t->name !== $nazwa || mb_strlen( wp_strip_all_tags( $t->description ) ) < 60 ) wp_update_term( $t->term_id, 'product_cat', array( 'name' => $nazwa, 'description' => $opis ) );
}
pbs2( 'kategorie: tytuły i opisy SEO (Akcesoria, Noże, Wędki, podkategorie marek, Balansówki)' );

// Strona sklepu (wszystkie produkty): WooCommerce utworzył ją po angielsku jako „Shop” /shop/ – polska nazwa, adres /sklep/ + 301.
$shop = wc_get_page_id( 'shop' );
if ( $shop > 0 ) {
	if ( 'sklep' !== get_post_field( 'post_name', $shop ) ) {
		wp_update_post( array( 'ID' => $shop, 'post_title' => 'Sklep', 'post_name' => 'sklep' ) );
		pbs2( 'strona sklepu: /shop/ → /sklep/' );
	}
	update_post_meta( $shop, 'rank_math_title', 'Sklep wędkarski PB Fish – przynęty i wędki podlodowe na okonia' );
	update_post_meta( $shop, 'rank_math_description', 'Wszystkie produkty PB Fish: balansówki, blachy podlodowe, cykady VIB, wędki i kołowrotki podlodowe Iron Wolf i Larus. Wysyłka w 24 h, darmowa dostawa od 199 zł.' );
	// przekierowanie 301 /shop/ → /sklep/: mu-plugins/pbfish.php (tabela przekierowań Rank Math nie istnieje)
}

// Poradnik: kategoria wpisów i strona z listą wpisów (artykuły pisze właściciel).
WP_CLI::log( '== Poradnik' );
$kat = get_term_by( 'slug', 'poradnik', 'category' );
if ( ! $kat ) { $r = wp_insert_term( 'Poradnik', 'category', array( 'slug' => 'poradnik', 'description' => 'Porady wędkarskie: łowienie okonia spod lodu, dobór sprzętu i przynęt.' ) ); pbs2( 'kategoria Poradnik' ); }
$kat = get_term_by( 'slug', 'poradnik', 'category' );
update_option( 'default_category', $kat->term_id );
$unc = get_term_by( 'slug', 'uncategorized', 'category' ) ?: get_term_by( 'slug', 'bez-kategorii', 'category' );
if ( $unc && $unc->term_id != $kat->term_id && ! $unc->count ) wp_delete_term( $unc->term_id, 'category' );
$strona = get_page_by_path( 'poradnik' );
if ( ! $strona ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Poradnik', 'post_name' => 'poradnik', 'post_content' => '' ) );
	pbs2( 'strona Poradnik' );
} else { $id = $strona->ID; }
update_option( 'page_for_posts', $id );
update_option( 'show_on_front', 'page' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'category_base', 'poradnik-kategoria' );
update_option( 'posts_per_page', 12 );
set_theme_mod( 'blog_layout', 'no-sidebar' );       // lista artykułów bez pustego paska bocznego
set_theme_mod( 'blog_post_layout', 'no-sidebar' );  // artykuł bez paska bocznego (tekst wyśrodkowany, mu-plugin)
set_theme_mod( 'blog_style', 'normal' );
flush_rewrite_rules( false );

WP_CLI::success( 'SEO i poradnik gotowe.' );
