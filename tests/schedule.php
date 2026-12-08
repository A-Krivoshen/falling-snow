<?php
/**
 * Holiday window, including the year wrap. No WordPress load.
 *
 * php tests/schedule.php
 *
 * @package Krivoshein_Snow
 */

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/includes/class-krivoshein-snow-schedule.php';

/**
 * Stop on the first mismatch.
 *
 * @param bool   $expected Expected result.
 * @param bool   $actual   Actual result.
 * @param string $label    Case name.
 */
function krivoshein_snow_assert( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL {$label}\n" );
		exit( 1 );
	}
	echo "ok {$label}\n";
}

krivoshein_snow_assert( true, Krivoshein_Snow_Schedule::contains( 12, 1, 12, 1, 1, 15 ), '1 December' );
krivoshein_snow_assert( true, Krivoshein_Snow_Schedule::contains( 12, 31, 12, 1, 1, 15 ), '31 December' );
krivoshein_snow_assert( true, Krivoshein_Snow_Schedule::contains( 1, 1, 12, 1, 1, 15 ), '1 January' );
krivoshein_snow_assert( true, Krivoshein_Snow_Schedule::contains( 1, 15, 12, 1, 1, 15 ), '15 January' );
krivoshein_snow_assert( false, Krivoshein_Snow_Schedule::contains( 1, 16, 12, 1, 1, 15 ), '16 January' );
krivoshein_snow_assert( false, Krivoshein_Snow_Schedule::contains( 11, 30, 12, 1, 1, 15 ), '30 November' );
krivoshein_snow_assert( true, Krivoshein_Snow_Schedule::contains( 3, 10, 3, 1, 3, 20 ), '10 March inside' );
krivoshein_snow_assert( false, Krivoshein_Snow_Schedule::contains( 3, 21, 3, 1, 3, 20 ), '21 March outside' );

echo "schedule ok\n";
