<?php
/**
 * Gutenberg block: snow inside one section.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the snow block.
 */
class Krivoshein_Snow_Block {

	/**
	 * Register scripts and the block type.
	 */
	public static function register() {
		wp_register_script(
			'krivoshein-snow-editor',
			KRIVOSHEIN_SNOW_URL . 'blocks/snow/edit.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			KRIVOSHEIN_SNOW_VERSION,
			true
		);
		wp_set_script_translations( 'krivoshein-snow-editor', 'krivoshein-falling-snow', KRIVOSHEIN_SNOW_DIR . 'languages' );

		register_block_type(
			KRIVOSHEIN_SNOW_DIR . 'blocks/snow',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Server render.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @param string              $content    Inner blocks HTML.
	 * @return string
	 */
	public static function render( $attributes, $content ) {
		$inner = wp_kses_post( do_shortcode( (string) $content ) );

		if ( ! Krivoshein_Snow_Frontend::effect_enabled() ) {
			return $inner;
		}

		$density = isset( $attributes['density'] ) ? (string) $attributes['density'] : 'normal';
		if ( ! in_array( $density, array( 'low', 'normal', 'high' ), true ) ) {
			$density = 'normal';
		}

		Krivoshein_Snow_Frontend::enqueue();

		$wrapper = get_block_wrapper_attributes(
			array(
				'class'        => 'krivoshein-snow-block',
				'data-density' => $density,
			)
		);

		return '<div ' . $wrapper . '><canvas class="krivoshein-snow-canvas" aria-hidden="true"></canvas><div class="krivoshein-snow-block__content">' . $inner . '</div></div>';
	}
}
