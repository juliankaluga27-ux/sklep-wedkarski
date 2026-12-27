<?php
/**
 * Plugin Name: PB Fish – IndexNow (Bing i inne wyszukiwarki)
 * Description: 27.12.2026. Potwierdza własność domeny dla IndexNow: /<klucz>.txt (klucz publiczny, opcja pbfish_indexnow_klucz). Zgłoszenia wysyła setup/indexnow.php.
 */
defined('ABSPATH') || exit;
add_action('init', function () {
	$k = (string) get_option('pbfish_indexnow_klucz');
	if ($k !== '' && strtok($_SERVER['REQUEST_URI'] ?? '', '?') === "/$k.txt") { header('Content-Type: text/plain; charset=utf-8'); header('X-Robots-Tag: noindex'); echo $k; exit; }
}, 0);
