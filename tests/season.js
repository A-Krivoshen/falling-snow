/**
 * The browser uses the same day stamp as PHP: month * 32 + day.
 */
'use strict';

var snow = require( '../assets/js/snow.js' );

function check( label, actual, expected ) {
	if ( actual !== expected ) {
		console.error( 'FAIL ' + label );
		process.exitCode = 1;
		return;
	}
	console.log( 'ok ' + label );
}

var wrap = {
	enabled: true,
	timezone: 'UTC',
	start: { month: 12, day: 1 },
	end: { month: 1, day: 15 }
};

check( '1 December', snow.inSeason( wrap, { month: 12, day: 1 } ), true );
check( '31 December', snow.inSeason( wrap, { month: 12, day: 31 } ), true );
check( '1 January', snow.inSeason( wrap, { month: 1, day: 1 } ), true );
check( '15 January', snow.inSeason( wrap, { month: 1, day: 15 } ), true );
check( '16 January', snow.inSeason( wrap, { month: 1, day: 16 } ), false );
check( '30 November', snow.inSeason( wrap, { month: 11, day: 30 } ), false );
check( 'schedule off', snow.inSeason( { enabled: false, start: wrap.start, end: wrap.end }, { month: 6, day: 1 } ), true );

var march = {
	enabled: true,
	start: { month: 3, day: 1 },
	end: { month: 3, day: 20 }
};
check( '10 March', snow.inSeason( march, { month: 3, day: 10 } ), true );
check( '21 March', snow.inSeason( march, { month: 3, day: 21 } ), false );

if ( ! process.exitCode ) {
	console.log( 'season ok' );
}
