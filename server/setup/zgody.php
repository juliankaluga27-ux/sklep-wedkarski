<?php
/**
 * Baner zgód Complianz: polskie teksty i kolory sklepu (idempotentne).  wp eval-file /setup/zgody.php
 * Rozmiar/odstępy banera: CSS w mu-plugins/pbfish.php (.cmplz-cookiebanner).
 */
if ( ! class_exists( 'CMPLZ_COOKIEBANNER' ) ) { WP_CLI::log( 'Complianz nieaktywny – pomijam' ); return; }
// Complianz zapisuje baner tylko jako administrator
$adm = get_users( array( 'role' => 'administrator', 'number' => 1 ) ); if ( $adm ) wp_set_current_user( $adm[0]->ID );
if ( function_exists( 'cmplz_update_option' ) ) cmplz_update_option( 'uses_ad_cookies', 'yes' ); // kategoria Marketing (Meta Pixel, 2026-12-05)
$b = new CMPLZ_COOKIEBANNER( 1 );
$b->title = 'Baner PB Fish';
$b->header = array( 'text' => 'Dopasujemy sklep do Ciebie 🎣', 'show' => 1 );
$b->message_optin = 'Używamy plików cookie, żeby sklep działał poprawnie, a za Twoją zgodą także do statystyk (Google Analytics) i dopasowania reklam (Meta). Dzięki temu pokazujemy Ci przynęty i sprzęt, które Cię interesują, zamiast przypadkowych ofert. Zgodę możesz zmienić w każdej chwili.';
$b->accept = 'Akceptuję wszystkie';
$b->dismiss = array( 'text' => 'Odrzuć', 'show' => 1 );
$b->view_preferences = 'Ustawienia';
$b->save_preferences = 'Zapisz wybór';
$b->revoke = 'Zgody cookie';
$b->category_functional = 'Niezbędne';
$b->category_prefs = array( 'text' => 'Preferencje', 'show' => 1 );
$b->category_stats = array( 'text' => 'Statystyki', 'show' => 1 );
$b->category_all = array( 'text' => 'Marketing', 'show' => 1 );
$b->functional_text = array( 'text' => 'Niezbędne do działania sklepu: koszyk, logowanie, składanie zamówienia.', 'show' => 1 );
$b->preferences_text = array( 'text' => 'Zapamiętują Twoje ustawienia na stronie.', 'show' => 1 );
$b->statistics_text = array( 'text' => 'Anonimowe statystyki odwiedzin (Google Analytics) – pomagają nam ulepszać sklep.', 'show' => 1 );
$b->statistics_text_anonymous = array( 'text' => 'Anonimowe statystyki odwiedzin – pomagają nam ulepszać sklep.', 'show' => 1 );
$b->marketing_text = array( 'text' => 'Pozwalają dopasować reklamy do Twoich zainteresowań.', 'show' => 1 );
$b->position = 'bottom-left';
$b->banner_width = 380;
$b->font_size = 12;
$b->colorpalette_background = array( 'color' => '#ffffff', 'border' => '#e3e9ee' );
$b->colorpalette_text = array( 'color' => '#2b3a42', 'hyperlink' => '#0b4f6c' );
$b->colorpalette_toggles = array( 'background' => '#0b4f6c', 'bullet' => '#ffffff', 'inactive' => '#9aa7ae' );
$b->colorpalette_button_accept = array( 'background' => '#e07a1f', 'border' => '#e07a1f', 'text' => '#ffffff' );
$b->colorpalette_button_deny = array( 'background' => '#f4f7f9', 'border' => '#e3e9ee', 'text' => '#2b3a42' );
$b->colorpalette_button_settings = array( 'background' => '#f4f7f9', 'border' => '#e3e9ee', 'text' => '#2b3a42' );
$b->colorpalette_border_radius = array( 'top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10, 'type' => 'px' );
$b->buttons_border_radius = array( 'top' => 6, 'right' => 6, 'bottom' => 6, 'left' => 6, 'type' => 'px' );
$b->save();
WP_CLI::success( 'Baner zgód: polskie teksty, kolory sklepu, mniejszy rozmiar.' );
