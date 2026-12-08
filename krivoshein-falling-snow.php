<?php
/**
 * Plugin Name:       Krivoshein Falling Snow
 * Plugin URI:        https://github.com/A-Krivoshen/falling-snow
 * Description:       Falling snow for WordPress with depth, wind, and a holiday schedule.
 * Version:           2.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Aleksey Krivoshein
 * Author URI:        https://krivoshein.site
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       krivoshein-falling-snow
 * Domain Path:       /languages
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'KRIVOSHEIN_SNOW_LOADED' ) ) {
	return;
}

define( 'KRIVOSHEIN_SNOW_LOADED', true );
define( 'KRIVOSHEIN_SNOW_VERSION', '2.0.0' );
define( 'KRIVOSHEIN_SNOW_FILE', __FILE__ );
define( 'KRIVOSHEIN_SNOW_DIR', plugin_dir_path( __FILE__ ) );
define( 'KRIVOSHEIN_SNOW_URL', plugin_dir_url( __FILE__ ) );
define( 'KRIVOSHEIN_SNOW_OPTION', 'krivoshein_snow' );

require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-schedule.php';
require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-presets.php';
require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-settings.php';
require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-migration.php';
require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-frontend.php';
require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-block.php';
require_once KRIVOSHEIN_SNOW_DIR . 'includes/class-krivoshein-snow-plugin.php';

Krivoshein_Snow_Migration::run();
Krivoshein_Snow_Plugin::init();
