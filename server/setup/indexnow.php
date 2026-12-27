<?php
/**
 * IndexNow (27.12.2026, prośba właściciela): zgłasza do Binga (i innych wyszukiwarek protokołu) tylko nowe i zmienione adresy –
 * produkty (nazwa, opis, cena, dostępność, zdjęcie), kategorie, strony, wpisy. Stan: opcja pbfish_indexnow_stan [adres => suma].
 * pbfish (27.12.2026, na wzór June): cron co 3 h (server/indexnow.sh); pomija noindex (Rank Math), koszyk/kasę/konto; kategorie produktów + marki. Użycie: wp eval-file /setup/indexnow.php [test]
 */
global $wpdb; @ini_set('memory_limit', '1024M');
$tryb = $args[0] ?? '';
$klucz = (string) get_option('pbfish_indexnow_klucz');
if ($klucz === '') { $klucz = bin2hex(random_bytes(16)); update_option('pbfish_indexnow_klucz', $klucz); }
$host = wp_parse_url(home_url(), PHP_URL_HOST);
$akt = [];
$meta = [];
foreach ($wpdb->get_results("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_price','_stock_status','_thumbnail_id','rank_math_robots')") as $m) $meta[$m->post_id][$m->meta_key][] = $m->meta_value;
$i = 0;
foreach ($wpdb->get_results("SELECT ID, post_type, post_title, MD5(post_content) h FROM {$wpdb->posts} WHERE post_type IN ('product','page','post') AND post_status='publish' AND post_password=''") as $p) {
	$m = $meta[$p->ID] ?? [];
	if (strpos(implode('', $m['rank_math_robots'] ?? []), 'noindex') !== false) continue;
	if ($p->post_type === 'page' && in_array((int) $p->ID, [wc_get_page_id('cart'), wc_get_page_id('checkout'), wc_get_page_id('myaccount')], true)) continue;
	$akt[get_permalink($p->ID)] = md5($p->post_title . $p->h . implode(',', $m['_price'] ?? []) . implode('', $m['_stock_status'] ?? []) . implode('', $m['_thumbnail_id'] ?? []));
	if (++$i % 500 === 0) wp_cache_flush_runtime();
}
foreach (get_terms(['taxonomy' => ['product_cat', 'product_brand'], 'hide_empty' => true]) as $t) {
	if (strpos(maybe_serialize(get_term_meta($t->term_id, 'rank_math_robots', true)), 'noindex') !== false) continue;
	$akt[get_term_link($t)] = md5($t->name . $t->description);
}
$stan = (array) get_option('pbfish_indexnow_stan', []);
$zmiany = array_keys(array_filter($akt, fn($s, $u) => ($stan[$u] ?? '') !== $s, ARRAY_FILTER_USE_BOTH));
$zniknely = array_values(array_diff(array_keys($stan), array_keys($akt)));     // np. produkt wyłączony / nowy adres → niech odwiedzą i zobaczą 301/404
$lista = array_values(array_unique(array_merge($zmiany, $zniknely)));
if ($tryb === 'test') { WP_CLI::success('do zgłoszenia: ' . count($lista) . ' z ' . count($akt) . ' | ' . implode(' ', array_slice($lista, 0, 3))); return; }
if (!$lista) { WP_CLI::success('IndexNow: bez zmian (' . count($akt) . ' adresów)'); return; }
$ok = 0; $kody = [];
foreach (array_chunk($lista, 5000) as $cz) {
	$r = wp_remote_post('https://api.indexnow.org/indexnow', ['timeout' => 60, 'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
		'body' => wp_json_encode(['host' => $host, 'key' => $klucz, 'keyLocation' => home_url("/$klucz.txt"), 'urlList' => $cz])]);
	$k = is_wp_error($r) ? $r->get_error_message() : wp_remote_retrieve_response_code($r); $kody[] = $k;
	if (in_array($k, [200, 202], true)) { $ok += count($cz); foreach ($cz as $u) { if (isset($akt[$u])) $stan[$u] = $akt[$u]; else unset($stan[$u]); } update_option('pbfish_indexnow_stan', $stan, false); }
	else { $kody[] = is_wp_error($r) ? '' : substr(wp_remote_retrieve_body($r), 0, 200); break; }
}
$tekst = "IndexNow: zgłoszone $ok z " . count($lista) . ' (odpowiedź: ' . implode(', ', array_filter($kody)) . ')';
$ok === count($lista) ? WP_CLI::success($tekst) : WP_CLI::warning($tekst);
