<?php
/**
 * Hooks the pieces together.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin bootstrap.
 */
class Krivoshein_Snow_Plugin {

	/**
	 * Page hook from add_options_page().
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'init', array( 'Krivoshein_Snow_Block', 'register' ) );
		add_action( 'admin_init', array( 'Krivoshein_Snow_Settings', 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KRIVOSHEIN_SNOW_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_post_krivoshein_snow_reset', array( 'Krivoshein_Snow_Settings', 'handle_reset' ) );
		add_action( 'admin_post_krivoshein_snow_export', array( 'Krivoshein_Snow_Settings', 'handle_export' ) );
		add_action( 'admin_post_krivoshein_snow_import', array( 'Krivoshein_Snow_Settings', 'handle_import' ) );

		add_action( 'wp_enqueue_scripts', array( 'Krivoshein_Snow_Frontend', 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( 'Krivoshein_Snow_Frontend', 'enqueue_screen' ) );
		add_shortcode( 'krivoshein_snow', array( 'Krivoshein_Snow_Frontend', 'shortcode' ) );
	}

	/**
	 * Load translations on init, not before.
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'krivoshein-falling-snow', false, dirname( plugin_basename( KRIVOSHEIN_SNOW_FILE ) ) . '/languages' );
	}

	/**
	 * Settings → Falling Snow.
	 */
	public static function menu() {
		self::$hook = (string) add_options_page(
			__( 'Krivoshein Falling Snow', 'krivoshein-falling-snow' ),
			__( 'Falling Snow', 'krivoshein-falling-snow' ),
			'manage_options',
			'krivoshein-snow',
			array( 'Krivoshein_Snow_Settings', 'render' )
		);
	}

	/**
	 * Settings screen assets only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function admin_assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'krivoshein-snow-admin',
			KRIVOSHEIN_SNOW_URL . 'assets/css/admin.css',
			array(),
			KRIVOSHEIN_SNOW_VERSION
		);
		wp_enqueue_style(
			'krivoshein-snow',
			KRIVOSHEIN_SNOW_URL . 'assets/css/snow.css',
			array(),
			KRIVOSHEIN_SNOW_VERSION
		);

		Krivoshein_Snow_Frontend::register_assets();
		wp_enqueue_script( 'krivoshein-snow' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script(
			'krivoshein-snow-admin',
			KRIVOSHEIN_SNOW_URL . 'assets/js/admin.js',
			array( 'krivoshein-snow', 'wp-color-picker', 'wp-i18n' ),
			KRIVOSHEIN_SNOW_VERSION,
			Krivoshein_Snow_Frontend::script_args()
		);
		wp_set_script_translations( 'krivoshein-snow-admin', 'krivoshein-falling-snow', KRIVOSHEIN_SNOW_DIR . 'languages' );

		$presets = array();
		foreach ( Krivoshein_Snow_Presets::all() as $id => $preset ) {
			$presets[ $id ] = $preset['values'];
		}

		wp_add_inline_script(
			'krivoshein-snow-admin',
			'window.krivosheinSnowAdmin = ' . wp_json_encode(
				array(
					'presets' => $presets,
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Plugins list shortcut.
	 *
	 * @param array<int,string> $links Existing links.
	 * @return array<int,string>
	 */
	public static function action_links( $links ) {
		$url      = admin_url( 'options-general.php?page=krivoshein-snow' );
		$settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'krivoshein-falling-snow' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}
}
