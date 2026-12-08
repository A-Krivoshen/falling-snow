<?php
/**
 * Holiday window, including ranges that cross 1 January.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Compares a month and day with a start and end that may wrap the year.
 */
class Krivoshein_Snow_Schedule {

	/**
	 * Whether a calendar day sits inside the window.
	 *
	 * @param int $month       Month, 1-12.
	 * @param int $day         Day, 1-31.
	 * @param int $start_month Start month.
	 * @param int $start_day   Start day.
	 * @param int $end_month   End month.
	 * @param int $end_day     End day.
	 * @return bool
	 */
	public static function contains( $month, $day, $start_month, $start_day, $end_month, $end_day ) {
		$start   = ( (int) $start_month * 32 ) + (int) $start_day;
		$end     = ( (int) $end_month * 32 ) + (int) $end_day;
		$current = ( (int) $month * 32 ) + (int) $day;

		if ( $start <= $end ) {
			return $current >= $start && $current <= $end;
		}

		return $current >= $start || $current <= $end;
	}

	/**
	 * Whether the saved window includes today in the site timezone.
	 *
	 * @param array<string,mixed> $settings Plugin settings.
	 * @return bool
	 */
	public static function is_today( $settings ) {
		if ( empty( $settings['schedule_enabled'] ) ) {
			return true;
		}

		$now = new DateTime( 'now', wp_timezone() );

		return self::contains(
			(int) $now->format( 'n' ),
			(int) $now->format( 'j' ),
			(int) $settings['start_month'],
			(int) $settings['start_day'],
			(int) $settings['end_month'],
			(int) $settings['end_day']
		);
	}
}
