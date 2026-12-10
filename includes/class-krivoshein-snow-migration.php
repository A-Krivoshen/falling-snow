<?php
/**
 * Moves Falling Snow 1.3 options into the 2.0 array the first time the new code loads.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-time migration from falling_snow_* options.
 */
class Krivoshein_Snow_Migration {

	/**
	 * Copy old options when they exist, then delete them.
	 *
	 * Runs on load so an update does not need a second activation.
	 */
	public static function run() {
		$enabled   = self::stored( 'falling_snow_enabled' );
		$color     = self::stored( 'falling_snow_color' );
		$intensity = self::stored( 'falling_snow_intensity' );

		if ( null === $enabled && null === $color && null === $intensity ) {
			return;
		}

		$existing = get_option( KRIVOSHEIN_SNOW_OPTION, null );
		if ( ! is_array( $existing ) ) {
			$settings = Krivoshein_Snow_Settings::defaults();

			// An unchecked 1.3 checkbox was omitted from the database. Only an explicit "1" stays on.
			$settings['enabled'] = ( null !== $enabled && self::is_on( $enabled ) ) ? 1 : 0;

			$clean_color = is_string( $color ) ? sanitize_hex_color( $color ) : '';
			if ( $clean_color ) {
				$settings['colors'][0] = $clean_color;
			}

			if ( is_numeric( $intensity ) ) {
				$settings['count']        = Krivoshein_Snow_Settings::clamp_int( $intensity, 10, 300, 50 );
				$settings['mobile_count'] = Krivoshein_Snow_Settings::clamp_int( (int) round( $settings['count'] * 0.45 ), 5, 150, 22 );
			}

			update_option( KRIVOSHEIN_SNOW_OPTION, $settings );

			/**
			 * Fires after 1.3 options are copied into krivoshein_snow.
			 *
			 * @param array<string,mixed> $settings Saved settings.
			 */
			do_action( 'krivoshein_snow_migrated', $settings );
		}

		delete_option( 'falling_snow_enabled' );
		delete_option( 'falling_snow_color' );
		delete_option( 'falling_snow_intensity' );
	}

	/**
	 * Read one option without the get_option default hiding a missing row.
	 *
	 * @param string $name Option name.
	 * @return mixed|null Null when the row is absent.
	 */
	private static function stored( $name ) {
		global $wpdb;

		// One-time read of a legacy option. The options API cannot tell "missing" from "stored false" when the default is false.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$value = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
				$name
			)
		);

		if ( null === $value ) {
			return null;
		}

		return maybe_unserialize( $value );
	}

	/**
	 * Old checkbox saved the string "1" when snow was on.
	 *
	 * @param mixed $value Stored value.
	 * @return bool
	 */
	private static function is_on( $value ) {
		return true === $value || 1 === $value || '1' === $value;
	}
}
