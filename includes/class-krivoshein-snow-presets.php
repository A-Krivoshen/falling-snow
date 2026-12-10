<?php
/**
 * One-click looks. A preset fills effect fields. It does not change where or when snow shows.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preset definitions.
 */
class Krivoshein_Snow_Presets {

	/**
	 * Presets keyed by id.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all() {
		return array(
			'light'    => array(
				'label'  => __( 'Light snow', 'krivoshein-falling-snow' ),
				'values' => array(
					'colors'   => array( '#ffffff', '', '' ),
					'shape'    => 'circle',
					'count'    => 28,
					'speed'    => 0.55,
					'size_min' => 1.2,
					'size_max' => 3.2,
					'opacity'  => 0.75,
					'wind'     => 0.15,
					'rotation' => 0,
					'sway'     => 1,
					'gusts'    => 0,
					'layers'   => 2,
				),
			),
			'snowfall' => array(
				'label'  => __( 'Snowfall', 'krivoshein-falling-snow' ),
				'values' => array(
					'colors'   => array( '#ffffff', '', '' ),
					'shape'    => 'mix',
					'count'    => 90,
					'speed'    => 1,
					'size_min' => 1.5,
					'size_max' => 5.5,
					'opacity'  => 0.9,
					'wind'     => 0.45,
					'rotation' => 1,
					'sway'     => 1,
					'gusts'    => 1,
					'layers'   => 3,
				),
			),
			'blizzard' => array(
				'label'  => __( 'Blizzard', 'krivoshein-falling-snow' ),
				'values' => array(
					'colors'   => array( '#ffffff', '#e7f2ff', '' ),
					'shape'    => 'mix',
					'count'    => 170,
					'speed'    => 2.1,
					'size_min' => 1.2,
					'size_max' => 4.2,
					'opacity'  => 0.85,
					'wind'     => 1.6,
					'rotation' => 1,
					'sway'     => 1,
					'gusts'    => 1,
					'layers'   => 3,
				),
			),
			'magic'    => array(
				'label'  => __( 'Magic', 'krivoshein-falling-snow' ),
				'values' => array(
					'colors'   => array( '#ffffff', '#d7c6ff', '#ffe29a' ),
					'shape'    => 'mix',
					'count'    => 70,
					'speed'    => 0.8,
					'size_min' => 1.4,
					'size_max' => 4,
					'opacity'  => 0.95,
					'wind'     => 0.3,
					'rotation' => 1,
					'sway'     => 1,
					'gusts'    => 0,
					'layers'   => 3,
				),
			),
			'minimal'  => array(
				'label'  => __( 'Minimal', 'krivoshein-falling-snow' ),
				'values' => array(
					'colors'   => array( '#ffffff', '', '' ),
					'shape'    => 'circle',
					'count'    => 16,
					'speed'    => 0.4,
					'size_min' => 1,
					'size_max' => 2.2,
					'opacity'  => 0.55,
					'wind'     => 0.05,
					'rotation' => 0,
					'sway'     => 0,
					'gusts'    => 0,
					'layers'   => 2,
				),
			),
		);
	}
}
