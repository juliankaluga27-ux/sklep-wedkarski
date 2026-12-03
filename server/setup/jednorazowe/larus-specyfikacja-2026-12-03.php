<?php
/** Jednorazowo (2026-12-03): w opisach Larus wiersze specyfikacji z jedną komórką („60 cm długości”) → nazwa | wartość. */
$WZ = array(
	'/^(\d+) cm długości$/u' => array( 'Długość', '$1 cm' ),
	'/^(\d+) cm w transporcie$/u' => array( 'Długość w transporcie', '$1 cm' ),
	'/^moc (.+)$/u' => array( 'Moc', '$1' ),
	'/^masa wędki (.+)$/u' => array( 'Masa wędki', '$1' ),
	'/^(\d+) częś(ć|ci)$/u' => array( 'Liczba części', '$1' ),
	'/^(\d+) przelot(ka|ki|ek)$/u' => array( 'Przelotki', '$1' ),
	'/^rękojeść (.+)$/u' => array( 'Rękojeść', '$1' ),
	'/^kompozyt (.+)$/u' => array( 'Materiał', 'kompozyt $1' ),
);
foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ) ) ) as $p ) {
	$d = $p->get_description();
	$n = preg_replace_callback( '#<tr>\s*<td>([^<]+)</td>\s*</tr>#u', function ( $m ) use ( $WZ ) {
		$t = rtrim( trim( $m[1] ), '.' );
		foreach ( $WZ as $re => $kv ) if ( preg_match( $re, $t ) ) return '<tr><td>' . $kv[0] . '</td><td>' . preg_replace( $re, $kv[1], $t ) . '</td></tr>';
		return $m[0];
	}, $d );
	if ( $n !== $d ) { $p->set_description( $n ); $p->save(); WP_CLI::log( '  #' . $p->get_id() . ' ' . $p->get_name() ); }
}
WP_CLI::success( 'Specyfikacje Larus poprawione.' );
