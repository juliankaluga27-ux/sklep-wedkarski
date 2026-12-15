( function () {
	var s = window.wc.wcSettings.getSetting( 'pbfish_p24_data', {} );
	var dec = window.wp.htmlEntities.decodeEntities;
	var el = window.wp.element.createElement;
	var tytul = dec( s.title || 'Przelewy24 – BLIK, szybki przelew, karta' );
	var Opis = function () { return el( 'div', null, dec( s.description || '' ) ); };
	window.wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'pbfish_p24',
		label: el( 'span', null, tytul ),
		ariaLabel: tytul,
		content: el( Opis ),
		edit: el( Opis ),
		canMakePayment: function () { return true; },
		supports: { features: [ 'products' ] }
	} );
} )();
