<?php
/**
 * Front output. Dates are checked again in the browser so a page cache cannot freeze the season.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Styles, script, shortcode, and the config object.
 */
class Krivoshein_Snow_Frontend {

	/**
	 * Whether the inline config was already attached.
	 *
	 * @var bool
	 */
	private static $configured = false;

	/**
	 * Register the shared assets. They are printed only after enqueue.
	 */
	public static function register_assets() {
		$args = self::script_args();

		wp_register_style(
			'krivoshein-snow',
			KRIVOSHEIN_SNOW_URL . 'assets/css/snow.css',
			array(),
			KRIVOSHEIN_SNOW_VERSION
		);

		wp_register_script(
			'krivoshein-snow',
			KRIVOSHEIN_SNOW_URL . 'assets/js/snow.js',
			array( 'wp-i18n' ),
			KRIVOSHEIN_SNOW_VERSION,
			$args
		);
		wp_set_script_translations( 'krivoshein-snow', 'krivoshein-falling-snow', KRIVOSHEIN_SNOW_DIR . 'languages' );
	}

	/**
	 * Footer script args. WordPress 6.3+ can defer. 6.2 only accepts a boolean.
	 *
	 * @return true|array<string,mixed>
	 */
	public static function script_args() {
		if ( version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ) {
			return array(
				'in_footer' => true,
				'strategy'  => 'defer',
			);
		}
		return true;
	}

	/**
	 * Full-screen snow when this request should have it.
	 *
	 * A block or shortcode in the post also gets assets here, before wp_head
	 * closes, so the layout does not jump when the markup renders.
	 */
	public static function enqueue_screen() {
		if ( is_admin() ) {
			return;
		}
		if ( self::screen_enabled() || self::content_requests_snow() ) {
			self::enqueue();
		}
	}

	/**
	 * Whether the current post contains the block or the shortcode.
	 *
	 * @return bool
	 */
	private static function content_requests_snow() {
		if ( ! self::effect_enabled() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		if ( function_exists( 'has_block' ) && has_block( 'krivoshein-snow/snow', $post ) ) {
			return true;
		}

		return has_shortcode( $post->post_content, 'krivoshein_snow' );
	}

	/**
	 * Enqueue assets and attach the config once.
	 */
	public static function enqueue() {
		// Block themes can render post content before wp_enqueue_scripts.
		self::register_assets();
		wp_enqueue_style( 'krivoshein-snow' );
		wp_enqueue_script( 'krivoshein-snow' );

		if ( self::$configured ) {
			return;
		}

		$added = wp_add_inline_script(
			'krivoshein-snow',
			'window.krivosheinSnowConfig = ' . wp_json_encode( self::config() ) . ';',
			'before'
		);
		if ( $added ) {
			self::$configured = true;
		}
	}

	/**
	 * Shortcode [krivoshein_snow]...[/krivoshein_snow].
	 *
	 * @param array<string,string>|string $atts    Attributes.
	 * @param string|null                 $content Inner content.
	 * @return string
	 */
	public static function shortcode( $atts, $content = '' ) {
		$inner = wp_kses_post( do_shortcode( (string) $content ) );

		if ( ! self::effect_enabled() ) {
			return $inner;
		}

		$atts = shortcode_atts(
			array(
				'density' => 'normal',
			),
			is_array( $atts ) ? $atts : array(),
			'krivoshein_snow'
		);

		$density = in_array( $atts['density'], array( 'low', 'normal', 'high' ), true ) ? $atts['density'] : 'normal';
		self::enqueue();

		return '<div class="krivoshein-snow-block" data-density="' . esc_attr( $density ) . '"><canvas class="krivoshein-snow-canvas" aria-hidden="true"></canvas><div class="krivoshein-snow-block__content">' . $inner . '</div></div>';
	}

	/**
	 * Whether the full-screen layer is allowed on this request.
	 *
	 * The date window is intentionally not applied here.
	 *
	 * @return bool
	 */
	public static function screen_enabled() {
		$settings = Krivoshein_Snow_Settings::get();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}
		if ( is_feed() || is_embed() ) {
			return false;
		}
		if ( ! empty( $settings['hide_logged_in'] ) && is_user_logged_in() ) {
			return false;
		}
		if ( ! self::scope_matches( $settings ) ) {
			return false;
		}

		/**
		 * Filter whether full-screen snow should be offered on this request.
		 *
		 * @param bool   $display  True when the screen may show snow.
		 * @param string $context  Always "screen" here.
		 */
		return (bool) apply_filters( 'krivoshein_snow_should_display', true, 'screen' );
	}

	/**
	 * Whether a block or shortcode may draw snow.
	 *
	 * @return bool
	 */
	public static function effect_enabled() {
		$settings = Krivoshein_Snow_Settings::get();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}
		if ( ! empty( $settings['hide_logged_in'] ) && is_user_logged_in() ) {
			return false;
		}

		/**
		 * Filter whether a block or shortcode may draw snow.
		 *
		 * @param bool   $display True when the effect may show.
		 * @param string $context Always "block" here.
		 */
		return (bool) apply_filters( 'krivoshein_snow_should_display', true, 'block' );
	}

	/**
	 * Config passed to the browser.
	 *
	 * @return array<string,mixed>
	 */
	public static function config() {
		$settings = Krivoshein_Snow_Settings::get();
		$colors   = array();
		foreach ( $settings['colors'] as $color ) {
			if ( is_string( $color ) && '' !== $color ) {
				$colors[] = $color;
			}
		}
		if ( ! $colors ) {
			$colors[] = '#ffffff';
		}

		$config = array(
			'fullscreen'     => self::screen_enabled(),
			'colors'         => $colors,
			'shape'          => $settings['shape'],
			'count'          => (int) $settings['count'],
			'mobile'         => ! empty( $settings['mobile'] ),
			'mobileCount'    => (int) $settings['mobile_count'],
			'speed'          => (float) $settings['speed'],
			'sizeMin'        => (float) $settings['size_min'],
			'sizeMax'        => (float) $settings['size_max'],
			'opacity'        => (float) $settings['opacity'],
			'wind'           => (float) $settings['wind'],
			'rotation'       => ! empty( $settings['rotation'] ),
			'sway'           => ! empty( $settings['sway'] ),
			'gusts'          => ! empty( $settings['gusts'] ),
			'layers'         => (int) $settings['layers'],
			'zIndex'         => (int) $settings['z_index'],
			'snowdrift'      => ! empty( $settings['snowdrift'] ),
			'cursor'         => ! empty( $settings['cursor_react'] ),
			'garland'        => ! empty( $settings['garland'] ),
			'garlandScheme'  => $settings['garland_scheme'],
			'reducedMotion'  => ! empty( $settings['reduced_motion'] ),
			'toggle'         => ! empty( $settings['visitor_toggle'] ),
			'togglePosition' => $settings['toggle_position'],
			'toggleStyle'    => $settings['toggle_style'],
			'schedule'       => array(
				'enabled'  => ! empty( $settings['schedule_enabled'] ),
				'timezone' => wp_timezone_string() ? wp_timezone_string() : 'UTC',
				'start'    => array(
					'month' => (int) $settings['start_month'],
					'day'   => (int) $settings['start_day'],
				),
				'end'      => array(
					'month' => (int) $settings['end_month'],
					'day'   => (int) $settings['end_day'],
				),
			),
			'i18n'           => array(
				'off' => __( 'Turn snow off', 'krivoshein-falling-snow' ),
				'on'  => __( 'Turn snow on', 'krivoshein-falling-snow' ),
			),
		);

		/**
		 * Filter the config object sent to the browser.
		 *
		 * @param array<string,mixed> $config   Config.
		 * @param array<string,mixed> $settings Saved settings.
		 */
		$filtered = apply_filters( 'krivoshein_snow_config', $config, $settings );
		return is_array( $filtered ) ? $filtered : $config;
	}

	/**
	 * Location rules. Dates are not part of this check.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return bool
	 */
	private static function scope_matches( $settings ) {
		$scope = isset( $settings['scope'] ) ? (string) $settings['scope'] : 'site';
		$id    = (int) get_queried_object_id();

		if ( 'front' === $scope ) {
			return is_front_page();
		}

		if ( 'include' === $scope ) {
			$ids = isset( $settings['include_ids'] ) && is_array( $settings['include_ids'] ) ? $settings['include_ids'] : array();
			return is_singular() && in_array( $id, $ids, true );
		}

		if ( 'omit' === $scope ) {
			$ids = isset( $settings['exclude_ids'] ) && is_array( $settings['exclude_ids'] ) ? $settings['exclude_ids'] : array();
			if ( is_singular() && in_array( $id, $ids, true ) ) {
				return false;
			}
			return true;
		}

		if ( 'types' === $scope ) {
			$types = isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ? $settings['post_types'] : array();
			return is_singular( $types );
		}

		return true;
	}
}
