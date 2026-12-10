<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete this plugin's options on one site.
 */
function krivoshein_snow_delete_site_options() {
	delete_option( 'krivoshein_snow' );
	delete_option( 'falling_snow_enabled' );
	delete_option( 'falling_snow_color' );
	delete_option( 'falling_snow_intensity' );
	delete_transient( 'krivoshein_snow_notice' );
}

if ( is_multisite() ) {
	$krivoshein_snow_offset = 0;
	do {
		$krivoshein_snow_site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $krivoshein_snow_offset,
			)
		);
		foreach ( $krivoshein_snow_site_ids as $krivoshein_snow_site_id ) {
			switch_to_blog( (int) $krivoshein_snow_site_id );
			krivoshein_snow_delete_site_options();
			restore_current_blog();
		}
		$krivoshein_snow_found   = count( $krivoshein_snow_site_ids );
		$krivoshein_snow_offset += 100;
	} while ( 100 === $krivoshein_snow_found );
} else {
	krivoshein_snow_delete_site_options();
}
