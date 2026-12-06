<?php
/**
 * Mail z listą rzeczy do zrobienia dla właściciela (co 2 dni, 6:00 czasu polskiego) – wysyłka przez sklep (Brevo).
 * Lista: /home/deploy/przypomnienia/lista.md (POZA repozytorium) – nagłówki „# …”, punkty „- …”. Pusta lista = brak maila.
 * Uruchamia server/przypomnienie.sh z crona. Argument „test” = wyślij od razu (bez sprawdzania dnia i godziny).
 */
$plik = '/przyp/lista.md';
$test = in_array( 'test', (array) ( $args ?? array() ), true ) || getenv( 'PB_TEST' );
$tz = new DateTimeZone( 'Europe/Warsaw' ); $teraz = new DateTime( 'now', $tz );
if ( ! $test ) {
	if ( (int) $teraz->format( 'G' ) !== 6 ) return;                                          // tylko 6:00 czasu polskiego (zima/lato)
	if ( ( (int) floor( $teraz->getTimestamp() / 86400 ) ) % 2 !== 0 ) return;               // co 2 dni
	if ( get_option( 'pbfish_przyp_ostatnio' ) === $teraz->format( 'Y-m-d' ) ) return;         // raz dziennie
}
if ( ! is_readable( $plik ) ) { WP_CLI::warning( 'brak listy' ); return; }
$sekcje = array(); $akt = 'Do zrobienia'; $n = 0;
foreach ( file( $plik, FILE_IGNORE_NEW_LINES ) as $l ) {
	$l = trim( $l );
	if ( preg_match( '/^#\s*(.+)$/u', $l, $m ) ) { $akt = $m[1]; continue; }
	if ( preg_match( '/^[-*]\s*(.+)$/u', $l, $m ) ) { $sekcje[ $akt ][] = $m[1]; $n++; }
}
if ( ! $n ) return;
$h = '<p style="margin:0 0 14px">Dzień dobry! Lista na najbliższe dni:</p>';
foreach ( $sekcje as $tytul => $pkt ) {
	$h .= '<h3 style="margin:18px 0 8px;font-size:16px;color:#0b4f6c">' . esc_html( $tytul ) . '</h3><table role="presentation" style="width:100%;border-collapse:collapse">';
	foreach ( $pkt as $p ) $h .= '<tr><td style="width:26px;vertical-align:top;padding:6px 0;font-size:16px">☐</td><td style="padding:6px 0;font-size:15px;line-height:1.45;border-bottom:1px solid #e3e9ee">' . esc_html( $p ) . '</td></tr>';
	$h .= '</table>';
}
$h .= '<p style="margin:20px 0 0;font-size:13px;color:#5d6f78">Zmiany listy: napisz do Claude w rozmowie o sklepie („dodaj do listy…”, „zrobione: …”). Następne przypomnienie za 2 dni o 6:00.</p>';
$m = WC()->mailer();
$ok = $m->send( 'kamilkaluga@gmail.com', 'PB Fish – do zrobienia (' . $n . ') – ' . $teraz->format( 'j.m' ), $m->wrap_message( 'Do zrobienia', $h ), "Content-Type: text/html\r\n" );
if ( $ok && ! $test ) update_option( 'pbfish_przyp_ostatnio', $teraz->format( 'Y-m-d' ), false );
WP_CLI::log( ( $ok ? 'wysłano' : 'BŁĄD wysyłki' ) . " ($n punktów)" );
