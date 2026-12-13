<?php
/**
 * Mail z tygodniowym audytem pbfish.pl (server/audyt.sh → audyt/audyt.py → /audyt/raport.json + zrzuty). Wysyłka przez sklep (Brevo).
 * Zawsze wysyła: temat „OK” albo liczba problemów; zrzuty strony głównej i karty produktu (telefon, komputer) w załącznikach.
 */
$dir = '/audyt';
$r = json_decode( (string) @file_get_contents( "$dir/raport.json" ), true );
if ( ! $r ) { WP_CLI::warning( 'brak raportu' ); return; }
$prob = (array) ( $r['problemy'] ?? array() );
$n = array_sum( array_map( 'count', $prob ) );
$h = '<p style="margin:0 0 12px">Tygodniowa kontrola sklepu pbfish.pl (' . esc_html( $r['data'] ) . '): adresy, tytuły i opisy, H1, indeksowanie, mapa strony, feed Google ↔ strony, '
	. 'feed Allegro, zakazane słowa (inne ryby, rzeki, „blacha”), llms.txt, szybkość i wygląd strony głównej oraz karty produktu.</p>';
if ( ! $n ) {
	$h .= '<p style="margin:0 0 14px;padding:12px 14px;background:#e8f6ee;border-radius:8px;color:#1e8449;font-weight:600">✓ Nie znaleziono problemów.</p>';
} else {
	$h .= '<p style="margin:0 0 14px;padding:12px 14px;background:#fdecea;border-radius:8px;color:#b03a2e;font-weight:600">Znaleziono problemów: ' . $n . '. Prześlij ten mail do Claude w rozmowie o sklepie – sprawdzi i poprawi.</p>';
	foreach ( $prob as $sekcja => $lista ) {
		$h .= '<h3 style="margin:16px 0 6px;font-size:15px;color:#0b4f6c">' . esc_html( $sekcja ) . ' (' . count( $lista ) . ')</h3><ul style="margin:0;padding-left:18px">';
		foreach ( array_slice( $lista, 0, 25 ) as $p ) $h .= '<li style="margin:3px 0;font-size:13px;line-height:1.4">' . esc_html( $p ) . '</li>';
		if ( count( $lista ) > 25 ) $h .= '<li style="font-size:13px">… i ' . ( count( $lista ) - 25 ) . ' więcej</li>';
		$h .= '</ul>';
	}
}
$h .= '<h3 style="margin:18px 0 6px;font-size:15px;color:#0b4f6c">Dane</h3><table role="presentation" style="border-collapse:collapse;font-size:13px">';
foreach ( (array) ( $r['info'] ?? array() ) as $k => $v ) $h .= '<tr><td style="padding:2px 12px 2px 0;color:#5d6f78">' . esc_html( $k ) . '</td><td>' . esc_html( is_array( $v ) ? implode( '; ', $v ) : (string) $v ) . '</td></tr>';
$h .= '</table><p style="margin:16px 0 0;font-size:13px;color:#5d6f78">W załącznikach zrzuty: strona główna i karta produktu (telefon, komputer) – rzuć okiem, czy wszystko wygląda dobrze. Następna kontrola za tydzień (poniedziałek rano).</p>';
$zal = array_values( array_filter( glob( "$dir/*.jpg" ) ?: array(), 'is_readable' ) );
$m = WC()->mailer();
$temat = 'PB Fish – audyt sklepu: ' . ( $n ? "problemów: $n" : 'OK' ) . ' – ' . wp_date( 'j.m' );
$ok = $m->send( 'kamilkaluga@gmail.com', $temat, $m->wrap_message( 'Audyt sklepu', $h ), "Content-Type: text/html\r\n", $zal );
WP_CLI::log( ( $ok ? 'wysłano' : 'BŁĄD wysyłki' ) . " – $temat, załączniki: " . count( $zal ) );
