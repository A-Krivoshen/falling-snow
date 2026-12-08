<?php
/**
 * One option array, one settings screen.
 *
 * @package Krivoshein_Snow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings storage and the options page.
 */
class Krivoshein_Snow_Settings {

	/**
	 * Built-in values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'          => 1,
			'colors'           => array( '#ffffff', '', '' ),
			'shape'            => 'mix',
			'count'            => 90,
			'speed'            => 1,
			'size_min'         => 1.5,
			'size_max'         => 5.5,
			'opacity'          => 0.9,
			'wind'             => 0.45,
			'rotation'         => 1,
			'sway'             => 1,
			'gusts'            => 1,
			'layers'           => 3,
			'z_index'          => 10000,
			'scope'            => 'site',
			'include_ids'      => array(),
			'exclude_ids'      => array(),
			'post_types'       => array( 'post', 'page' ),
			'hide_logged_in'   => 0,
			'mobile'           => 1,
			'mobile_count'     => 40,
			'schedule_enabled' => 1,
			'start_month'      => 12,
			'start_day'        => 1,
			'end_month'        => 1,
			'end_day'          => 15,
			'snowdrift'        => 0,
			'cursor_react'     => 0,
			'garland'          => 0,
			'garland_scheme'   => 'classic',
			'reduced_motion'   => 1,
			'visitor_toggle'   => 0,
			'toggle_position'  => 'bottom-left',
			'toggle_style'     => 'text',
		);
	}

	/**
	 * Saved settings merged onto defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$stored = get_option( KRIVOSHEIN_SNOW_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings                = array_merge( self::defaults(), $stored );
		$settings['colors']      = self::colors( isset( $stored['colors'] ) ? $stored['colors'] : self::defaults()['colors'] );
		$settings['include_ids'] = self::id_list( isset( $stored['include_ids'] ) ? $stored['include_ids'] : array() );
		$settings['exclude_ids'] = self::id_list( isset( $stored['exclude_ids'] ) ? $stored['exclude_ids'] : array() );

		if ( isset( $stored['post_types'] ) && is_array( $stored['post_types'] ) ) {
			$settings['post_types'] = array_values( array_map( 'sanitize_key', $stored['post_types'] ) );
		}

		return $settings;
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			'krivoshein_snow',
			KRIVOSHEIN_SNOW_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Validate every field.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$clean    = $defaults;

		$clean['enabled']  = self::flag( isset( $input['enabled'] ) ? $input['enabled'] : 0 );
		$clean['colors']   = self::colors( isset( $input['colors'] ) ? $input['colors'] : array() );
		$clean['shape']    = self::choice( isset( $input['shape'] ) ? $input['shape'] : '', array( 'circle', 'flake', 'mix' ), 'mix' );
		$clean['count']    = self::clamp_int( isset( $input['count'] ) ? $input['count'] : $defaults['count'], 10, 300, 90 );
		$clean['speed']    = self::clamp_float( isset( $input['speed'] ) ? $input['speed'] : $defaults['speed'], 0.2, 3, 1 );
		$clean['size_min'] = self::clamp_float( isset( $input['size_min'] ) ? $input['size_min'] : $defaults['size_min'], 0.6, 20, 1.5 );
		$clean['size_max'] = self::clamp_float( isset( $input['size_max'] ) ? $input['size_max'] : $defaults['size_max'], 0.6, 40, 5.5 );
		if ( $clean['size_max'] < $clean['size_min'] ) {
			$clean['size_max'] = $clean['size_min'];
		}
		$clean['opacity']          = self::clamp_float( isset( $input['opacity'] ) ? $input['opacity'] : $defaults['opacity'], 0.15, 1, 0.9 );
		$clean['wind']             = self::clamp_float( isset( $input['wind'] ) ? $input['wind'] : $defaults['wind'], -2, 2, 0.45 );
		$clean['rotation']         = self::flag( isset( $input['rotation'] ) ? $input['rotation'] : 0 );
		$clean['sway']             = self::flag( isset( $input['sway'] ) ? $input['sway'] : 0 );
		$clean['gusts']            = self::flag( isset( $input['gusts'] ) ? $input['gusts'] : 0 );
		$clean['layers']           = 2 === (int) ( isset( $input['layers'] ) ? $input['layers'] : 3 ) ? 2 : 3;
		$clean['z_index']          = self::clamp_int( isset( $input['z_index'] ) ? $input['z_index'] : $defaults['z_index'], 1, 100000, 10000 );
		$clean['scope']            = self::choice( isset( $input['scope'] ) ? $input['scope'] : '', array( 'site', 'front', 'include', 'omit', 'types' ), 'site' );
		$clean['include_ids']      = self::id_list( isset( $input['include_ids'] ) ? $input['include_ids'] : array() );
		$clean['exclude_ids']      = self::id_list( isset( $input['exclude_ids'] ) ? $input['exclude_ids'] : array() );
		$clean['post_types']       = self::post_types( isset( $input['post_types'] ) ? $input['post_types'] : array() );
		$clean['hide_logged_in']   = self::flag( isset( $input['hide_logged_in'] ) ? $input['hide_logged_in'] : 0 );
		$clean['mobile']           = self::flag( isset( $input['mobile'] ) ? $input['mobile'] : 0 );
		$clean['mobile_count']     = self::clamp_int( isset( $input['mobile_count'] ) ? $input['mobile_count'] : $defaults['mobile_count'], 5, 150, 40 );
		$clean['schedule_enabled'] = self::flag( isset( $input['schedule_enabled'] ) ? $input['schedule_enabled'] : 0 );
		$clean['start_month']      = self::month( isset( $input['start_month'] ) ? $input['start_month'] : 12, 12 );
		$clean['start_day']        = self::day( $clean['start_month'], isset( $input['start_day'] ) ? $input['start_day'] : 1, 1 );
		$clean['end_month']        = self::month( isset( $input['end_month'] ) ? $input['end_month'] : 1, 1 );
		$clean['end_day']          = self::day( $clean['end_month'], isset( $input['end_day'] ) ? $input['end_day'] : 15, 15 );
		$clean['snowdrift']        = self::flag( isset( $input['snowdrift'] ) ? $input['snowdrift'] : 0 );
		$clean['cursor_react']     = self::flag( isset( $input['cursor_react'] ) ? $input['cursor_react'] : 0 );
		$clean['garland']          = self::flag( isset( $input['garland'] ) ? $input['garland'] : 0 );
		$clean['garland_scheme']   = self::choice( isset( $input['garland_scheme'] ) ? $input['garland_scheme'] : '', array( 'classic', 'warm', 'cool', 'rainbow' ), 'classic' );
		$clean['reduced_motion']   = self::flag( isset( $input['reduced_motion'] ) ? $input['reduced_motion'] : 0 );
		$clean['visitor_toggle']   = self::flag( isset( $input['visitor_toggle'] ) ? $input['visitor_toggle'] : 0 );
		$clean['toggle_position']  = self::choice( isset( $input['toggle_position'] ) ? $input['toggle_position'] : '', array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' ), 'bottom-left' );
		$clean['toggle_style']     = self::choice( isset( $input['toggle_style'] ) ? $input['toggle_style'] : '', array( 'text', 'icon' ), 'text' );

		return $clean;
	}

	/**
	 * Clamp an integer.
	 *
	 * @param mixed $value   Raw value.
	 * @param int   $min     Minimum.
	 * @param int   $max     Maximum.
	 * @param int   $fallback Fallback.
	 * @return int
	 */
	public static function clamp_int( $value, $min, $max, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return (int) $fallback;
		}
		$number = (int) $value;
		if ( $number < $min ) {
			return (int) $min;
		}
		if ( $number > $max ) {
			return (int) $max;
		}
		return $number;
	}

	/**
	 * Settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		$presets  = Krivoshein_Snow_Presets::all();
		$option   = KRIVOSHEIN_SNOW_OPTION;
		?>
		<div class="wrap krivoshein-snow-wrap">
			<h1><?php echo esc_html__( 'Krivoshein Falling Snow', 'krivoshein-falling-snow' ); ?></h1>
			<?php settings_errors( 'krivoshein_snow' ); ?>

			<div class="krivoshein-snow-preview-wrap">
				<canvas id="krivoshein-snow-preview" aria-hidden="true"></canvas>
			</div>
			<p class="description"><?php echo esc_html__( 'The preview follows the form. It does not wait for the holiday dates.', 'krivoshein-falling-snow' ); ?></p>

			<form method="post" action="options.php" id="krivoshein-snow-form">
				<?php settings_fields( 'krivoshein_snow' ); ?>

				<div class="nav-tab-wrapper krivoshein-snow-tabs" role="tablist">
					<?php self::tab_button( 'effect', __( 'Effect', 'krivoshein-falling-snow' ), true ); ?>
					<?php self::tab_button( 'display', __( 'Display', 'krivoshein-falling-snow' ), false ); ?>
					<?php self::tab_button( 'schedule', __( 'Schedule', 'krivoshein-falling-snow' ), false ); ?>
					<?php self::tab_button( 'extras', __( 'Extra effects', 'krivoshein-falling-snow' ), false ); ?>
					<?php self::tab_button( 'visitors', __( 'Visitors', 'krivoshein-falling-snow' ), false ); ?>
				</div>

				<div class="krivoshein-snow-section is-active" data-section="effect">
					<p class="krivoshein-snow-presets">
						<?php foreach ( $presets as $id => $preset ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $preset['label'] ); ?></button>
						<?php endforeach; ?>
					</p>
					<p class="description"><?php echo esc_html__( 'A preset fills the effect fields below. Save when you are happy with them.', 'krivoshein-falling-snow' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Snow', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'enabled', ! empty( $settings['enabled'] ), __( 'Show snow', 'krivoshein-falling-snow' ) ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Colors', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php
								foreach ( $settings['colors'] as $index => $color ) {
									printf(
										'<input type="text" class="krivoshein-snow-color" data-color-index="%1$d" name="%2$s[colors][%1$d]" value="%3$s" data-default-color="#ffffff" /> ',
										(int) $index,
										esc_attr( $option ),
										esc_attr( (string) $color )
									);
								}
								?>
								<p class="description"><?php echo esc_html__( 'Up to three colors. Each flake picks one. Leave the extra fields empty to use the first color only.', 'krivoshein-falling-snow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="krivoshein-snow-shape"><?php echo esc_html__( 'Shape', 'krivoshein-falling-snow' ); ?></label></th>
							<td>
								<select id="krivoshein-snow-shape" name="<?php echo esc_attr( $option ); ?>[shape]">
									<?php
									self::options(
										array(
											'mix'    => __( 'Mix', 'krivoshein-falling-snow' ),
											'circle' => __( 'Dots', 'krivoshein-falling-snow' ),
											'flake'  => __( 'Flakes', 'krivoshein-falling-snow' ),
										),
										$settings['shape']
									);
									?>
								</select>
							</td>
						</tr>
						<?php
						self::number_row( $option, 'count', __( 'Amount', 'krivoshein-falling-snow' ), $settings['count'], 10, 300, '1' );
						self::number_row( $option, 'speed', __( 'Speed', 'krivoshein-falling-snow' ), $settings['speed'], 0.2, 3, '0.05' );
						self::number_row( $option, 'size_min', __( 'Smallest size', 'krivoshein-falling-snow' ), $settings['size_min'], 0.6, 20, '0.1' );
						self::number_row( $option, 'size_max', __( 'Largest size', 'krivoshein-falling-snow' ), $settings['size_max'], 0.6, 40, '0.1' );
						self::number_row( $option, 'opacity', __( 'Opacity', 'krivoshein-falling-snow' ), $settings['opacity'], 0.15, 1, '0.05' );
						self::number_row( $option, 'wind', __( 'Wind', 'krivoshein-falling-snow' ), $settings['wind'], -2, 2, '0.05' );
						self::number_row( $option, 'z_index', __( 'Layer order', 'krivoshein-falling-snow' ), $settings['z_index'], 1, 100000, '1' );
						?>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Motion', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'rotation', ! empty( $settings['rotation'] ), __( 'Rotate flakes', 'krivoshein-falling-snow' ) ); ?>
								<br />
								<?php self::checkbox( $option, 'sway', ! empty( $settings['sway'] ), __( 'Sway as they fall', 'krivoshein-falling-snow' ) ); ?>
								<br />
								<?php self::checkbox( $option, 'gusts', ! empty( $settings['gusts'] ), __( 'Add gusts of wind', 'krivoshein-falling-snow' ) ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Depth', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<label><input type="radio" name="<?php echo esc_attr( $option ); ?>[layers]" value="2" <?php checked( 2, (int) $settings['layers'] ); ?> /> <?php echo esc_html__( 'Two layers', 'krivoshein-falling-snow' ); ?></label><br />
								<label><input type="radio" name="<?php echo esc_attr( $option ); ?>[layers]" value="3" <?php checked( 3, (int) $settings['layers'] ); ?> /> <?php echo esc_html__( 'Three layers', 'krivoshein-falling-snow' ); ?></label>
							</td>
						</tr>
					</table>
				</div>

				<div class="krivoshein-snow-section" data-section="display">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="krivoshein-snow-scope"><?php echo esc_html__( 'Where', 'krivoshein-falling-snow' ); ?></label></th>
							<td>
								<select id="krivoshein-snow-scope" name="<?php echo esc_attr( $option ); ?>[scope]">
									<?php
									self::options(
										array(
											'site'    => __( 'The whole site', 'krivoshein-falling-snow' ),
											'front'   => __( 'The front page only', 'krivoshein-falling-snow' ),
											'include' => __( 'Only these pages and posts', 'krivoshein-falling-snow' ),
											'omit'    => __( 'Everywhere except these pages and posts', 'krivoshein-falling-snow' ),
											'types'   => __( 'Selected post types', 'krivoshein-falling-snow' ),
										),
										$settings['scope']
									);
									?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="krivoshein-snow-include"><?php echo esc_html__( 'Include IDs', 'krivoshein-falling-snow' ); ?></label></th>
							<td>
								<textarea id="krivoshein-snow-include" name="<?php echo esc_attr( $option ); ?>[include_ids]" rows="4" cols="30"><?php echo esc_textarea( implode( "\n", $settings['include_ids'] ) ); ?></textarea>
								<p class="description"><?php echo esc_html__( 'One ID per line. Used when "Only these pages and posts" is selected.', 'krivoshein-falling-snow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="krivoshein-snow-exclude"><?php echo esc_html__( 'Exclude IDs', 'krivoshein-falling-snow' ); ?></label></th>
							<td>
								<textarea id="krivoshein-snow-exclude" name="<?php echo esc_attr( $option ); ?>[exclude_ids]" rows="4" cols="30"><?php echo esc_textarea( implode( "\n", $settings['exclude_ids'] ) ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Post types', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php
								$public = get_post_types( array( 'public' => true ), 'objects' );
								foreach ( $public as $type ) {
									printf(
										'<label><input type="checkbox" name="%1$s[post_types][]" value="%2$s" %3$s /> %4$s</label><br />',
										esc_attr( $option ),
										esc_attr( $type->name ),
										checked( in_array( $type->name, $settings['post_types'], true ), true, false ),
										esc_html( $type->labels->singular_name )
									);
								}
								?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Phones', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'mobile', ! empty( $settings['mobile'] ), __( 'Show snow on small screens', 'krivoshein-falling-snow' ) ); ?>
							</td>
						</tr>
						<?php self::number_row( $option, 'mobile_count', __( 'Amount on phones', 'krivoshein-falling-snow' ), $settings['mobile_count'], 5, 150, '1' ); ?>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Logged-in people', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'hide_logged_in', ! empty( $settings['hide_logged_in'] ), __( 'Hide snow for logged-in users', 'krivoshein-falling-snow' ) ); ?>
							</td>
						</tr>
					</table>
				</div>

				<div class="krivoshein-snow-section" data-section="schedule">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Dates', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'schedule_enabled', ! empty( $settings['schedule_enabled'] ), __( 'Only between these dates', 'krivoshein-falling-snow' ) ); ?>
								<p class="description">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: site timezone string. */
											__( 'Uses the site timezone (%s). A range that starts in December and ends in January is fine. The browser checks the date too, so a page cache does not keep snow on past the end date.', 'krivoshein-falling-snow' ),
											wp_timezone_string() ? wp_timezone_string() : 'UTC'
										)
									);
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Starts', 'krivoshein-falling-snow' ); ?></th>
							<td><?php self::month_day( $option, 'start', (int) $settings['start_month'], (int) $settings['start_day'] ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Ends', 'krivoshein-falling-snow' ); ?></th>
							<td><?php self::month_day( $option, 'end', (int) $settings['end_month'], (int) $settings['end_day'] ); ?></td>
						</tr>
					</table>
				</div>

				<div class="krivoshein-snow-section" data-section="extras">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Snowdrift', 'krivoshein-falling-snow' ); ?></th>
							<td><?php self::checkbox( $option, 'snowdrift', ! empty( $settings['snowdrift'] ), __( 'Pile a little snow along the bottom', 'krivoshein-falling-snow' ) ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Pointer', 'krivoshein-falling-snow' ); ?></th>
							<td><?php self::checkbox( $option, 'cursor_react', ! empty( $settings['cursor_react'] ), __( 'Flakes move away from the pointer', 'krivoshein-falling-snow' ) ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Lights', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'garland', ! empty( $settings['garland'] ), __( 'Hang lights along the top', 'krivoshein-falling-snow' ) ); ?>
								<p>
									<label for="krivoshein-snow-scheme"><?php echo esc_html__( 'Colors', 'krivoshein-falling-snow' ); ?></label>
									<select id="krivoshein-snow-scheme" name="<?php echo esc_attr( $option ); ?>[garland_scheme]">
										<?php
										self::options(
											array(
												'classic' => __( 'Classic', 'krivoshein-falling-snow' ),
												'warm'    => __( 'Warm', 'krivoshein-falling-snow' ),
												'cool'    => __( 'Cool', 'krivoshein-falling-snow' ),
												'rainbow' => __( 'Rainbow', 'krivoshein-falling-snow' ),
											),
											$settings['garland_scheme']
										);
										?>
									</select>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<div class="krivoshein-snow-section" data-section="visitors">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Motion', 'krivoshein-falling-snow' ); ?></th>
							<td><?php self::checkbox( $option, 'reduced_motion', ! empty( $settings['reduced_motion'] ), __( 'Hide snow when the system asks for less motion', 'krivoshein-falling-snow' ) ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Visitor button', 'krivoshein-falling-snow' ); ?></th>
							<td>
								<?php self::checkbox( $option, 'visitor_toggle', ! empty( $settings['visitor_toggle'] ), __( 'Let visitors turn snow off', 'krivoshein-falling-snow' ) ); ?>
								<p class="description"><?php echo esc_html__( 'The choice is saved in this browser only.', 'krivoshein-falling-snow' ); ?></p>
								<p>
									<label for="krivoshein-snow-toggle-position"><?php echo esc_html__( 'Corner', 'krivoshein-falling-snow' ); ?></label>
									<select id="krivoshein-snow-toggle-position" name="<?php echo esc_attr( $option ); ?>[toggle_position]">
										<?php
										self::options(
											array(
												'bottom-left' => __( 'Bottom left', 'krivoshein-falling-snow' ),
												'bottom-right' => __( 'Bottom right', 'krivoshein-falling-snow' ),
												'top-left' => __( 'Top left', 'krivoshein-falling-snow' ),
												'top-right' => __( 'Top right', 'krivoshein-falling-snow' ),
											),
											$settings['toggle_position']
										);
										?>
									</select>
								</p>
								<p>
									<label for="krivoshein-snow-toggle-style"><?php echo esc_html__( 'Look', 'krivoshein-falling-snow' ); ?></label>
									<select id="krivoshein-snow-toggle-style" name="<?php echo esc_attr( $option ); ?>[toggle_style]">
										<?php
										self::options(
											array(
												'text' => __( 'Text', 'krivoshein-falling-snow' ),
												'icon' => __( 'Icon', 'krivoshein-falling-snow' ),
											),
											$settings['toggle_style']
										);
										?>
									</select>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( 'Save changes', 'krivoshein-falling-snow' ) ); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Reset and backup', 'krivoshein-falling-snow' ); ?></h2>
			<p>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=krivoshein_snow_export' ), 'krivoshein_snow_export' ) ); ?>"><?php echo esc_html__( 'Export JSON', 'krivoshein-falling-snow' ); ?></a>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="krivoshein_snow_import" />
				<?php wp_nonce_field( 'krivoshein_snow_import' ); ?>
				<label for="krivoshein-snow-import"><?php echo esc_html__( 'Import JSON', 'krivoshein-falling-snow' ); ?></label>
				<input id="krivoshein-snow-import" type="file" name="krivoshein_snow_file" accept="application/json,.json" />
				<?php submit_button( __( 'Import', 'krivoshein-falling-snow' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="krivoshein_snow_reset" />
				<?php wp_nonce_field( 'krivoshein_snow_reset' ); ?>
				<?php submit_button( __( 'Reset to defaults', 'krivoshein-falling-snow' ), 'delete', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Replace settings with the defaults.
	 */
	public static function handle_reset() {
		self::guard( 'krivoshein_snow_reset' );
		update_option( KRIVOSHEIN_SNOW_OPTION, self::defaults() );
		self::redirect_notice( __( 'Settings were reset.', 'krivoshein-falling-snow' ), 'success' );
	}

	/**
	 * Download the current settings.
	 */
	public static function handle_export() {
		self::guard( 'krivoshein_snow_export' );
		$json = wp_json_encode( self::get() );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=krivoshein-falling-snow.json' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download, already encoded.
		exit;
	}

	/**
	 * Replace settings from an uploaded JSON file.
	 */
	public static function handle_import() {
		self::guard( 'krivoshein_snow_import' );
		check_admin_referer( 'krivoshein_snow_import' );

		if ( empty( $_FILES['krivoshein_snow_file'] ) || ! isset( $_FILES['krivoshein_snow_file']['tmp_name'] ) ) {
			self::redirect_notice( __( 'Choose a JSON file first.', 'krivoshein-falling-snow' ), 'error' );
		}

		$file = $_FILES['krivoshein_snow_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below, then sanitized as settings.
		$tmp  = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) ) {
			self::redirect_notice( __( 'The upload did not arrive.', 'krivoshein-falling-snow' ), 'error' );
		}

		$size = filesize( $tmp );
		if ( false === $size || $size > 100000 ) {
			self::redirect_notice( __( 'That file is too large.', 'krivoshein-falling-snow' ), 'error' );
		}

		$raw  = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload, size capped.
		$data = json_decode( (string) $raw, true );
		if ( ! is_array( $data ) ) {
			self::redirect_notice( __( 'That file is not valid JSON.', 'krivoshein-falling-snow' ), 'error' );
		}

		update_option( KRIVOSHEIN_SNOW_OPTION, self::sanitize( $data ) );
		self::redirect_notice( __( 'Settings imported.', 'krivoshein-falling-snow' ), 'success' );
	}

	/**
	 * Capability and nonce check for admin-post handlers.
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'krivoshein-falling-snow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Store a notice and go back to the settings screen.
	 *
	 * @param string $message Notice text.
	 * @param string $type    success|error.
	 */
	private static function redirect_notice( $message, $type ) {
		add_settings_error( 'krivoshein_snow', 'krivoshein_snow_notice', esc_html( $message ), $type );
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( admin_url( 'options-general.php?page=krivoshein-snow&settings-updated=true' ) );
		exit;
	}

	/**
	 * Checkbox plus a hidden 0 so an unchecked box is saved.
	 *
	 * @param string $option  Option name.
	 * @param string $key     Field key.
	 * @param bool   $checked Current state.
	 * @param string $label   Label.
	 */
	private static function checkbox( $option, $key, $checked, $label ) {
		printf(
			'<input type="hidden" name="%1$s[%2$s]" value="0" /><label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>',
			esc_attr( $option ),
			esc_attr( $key ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Number row.
	 *
	 * @param string    $option Option name.
	 * @param string    $key    Field key.
	 * @param string    $label  Label.
	 * @param int|float $value  Current value.
	 * @param int|float $min    Min.
	 * @param int|float $max    Max.
	 * @param string    $step   Step.
	 */
	private static function number_row( $option, $key, $label, $value, $min, $max, $step ) {
		$id = 'krivoshein-snow-' . $key;
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		printf(
			'<input type="number" id="%1$s" name="%2$s[%3$s]" value="%4$s" min="%5$s" max="%6$s" step="%7$s" />',
			esc_attr( $id ),
			esc_attr( $option ),
			esc_attr( $key ),
			esc_attr( (string) $value ),
			esc_attr( (string) $min ),
			esc_attr( (string) $max ),
			esc_attr( $step )
		);
		echo '</td></tr>';
	}

	/**
	 * Month and day selects.
	 *
	 * @param string $option Option name.
	 * @param string $which  start|end.
	 * @param int    $month  Month.
	 * @param int    $day    Day.
	 */
	private static function month_day( $option, $which, $month, $day ) {
		global $wp_locale;
		echo '<select name="' . esc_attr( $option ) . '[' . esc_attr( $which ) . '_month]">';
		for ( $i = 1; $i <= 12; $i++ ) {
			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				(int) $i,
				selected( $month, $i, false ),
				esc_html( $wp_locale->get_month( $i ) )
			);
		}
		echo '</select> ';
		echo '<select name="' . esc_attr( $option ) . '[' . esc_attr( $which ) . '_day]">';
		for ( $i = 1; $i <= 31; $i++ ) {
			printf(
				'<option value="%1$d" %2$s>%1$d</option>',
				(int) $i,
				selected( $day, $i, false )
			);
		}
		echo '</select>';
	}

	/**
	 * Select options.
	 *
	 * @param array<string,string> $choices Value => label.
	 * @param string               $current Current value.
	 */
	private static function options( $choices, $current ) {
		foreach ( $choices as $value => $label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $value ),
				selected( (string) $current, (string) $value, false ),
				esc_html( $label )
			);
		}
	}

	/**
	 * Tab button.
	 *
	 * @param string $id     Section id.
	 * @param string $label  Label.
	 * @param bool   $active Active tab.
	 */
	private static function tab_button( $id, $label, $active ) {
		printf(
			'<button type="button" class="nav-tab%1$s" role="tab" data-tab="%2$s" aria-selected="%3$s">%4$s</button>',
			$active ? ' nav-tab-active' : '',
			esc_attr( $id ),
			$active ? 'true' : 'false',
			esc_html( $label )
		);
	}

	/**
	 * Normalize up to three hex colors. The first one always exists.
	 *
	 * @param mixed $value Raw colors.
	 * @return array<int,string>
	 */
	private static function colors( $value ) {
		$colors = array( '', '', '' );
		if ( is_array( $value ) ) {
			$index = 0;
			foreach ( $value as $color ) {
				if ( $index > 2 ) {
					break;
				}
				$clean            = sanitize_hex_color( is_string( $color ) ? $color : '' );
				$colors[ $index ] = $clean ? $clean : '';
				++$index;
			}
		}
		if ( '' === $colors[0] ) {
			$colors[0] = '#ffffff';
		}
		return $colors;
	}

	/**
	 * Whitelist a string.
	 *
	 * @param mixed             $value   Raw value.
	 * @param array<int,string> $allowed Allowed values.
	 * @param string            $fallback Fallback.
	 * @return string
	 */
	private static function choice( $value, $allowed, $fallback ) {
		$value = is_string( $value ) ? $value : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * 1 or 0.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	private static function flag( $value ) {
		return ( true === $value || 1 === $value || '1' === $value || 'true' === $value ) ? 1 : 0;
	}

	/**
	 * Clamp a float.
	 *
	 * @param mixed $value   Raw value.
	 * @param float $min     Minimum.
	 * @param float $max     Maximum.
	 * @param float $fallback Fallback.
	 * @return float
	 */
	private static function clamp_float( $value, $min, $max, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return (float) $fallback;
		}
		$number = (float) $value;
		if ( $number < $min ) {
			return (float) $min;
		}
		if ( $number > $max ) {
			return (float) $max;
		}
		return $number;
	}

	/**
	 * Positive IDs from a list or a textarea.
	 *
	 * @param mixed $value Raw value.
	 * @return array<int,int>
	 */
	private static function id_list( $value ) {
		if ( is_array( $value ) ) {
			$parts = $value;
		} else {
			$parts = preg_split( '/[\s,]+/', (string) $value );
			if ( ! is_array( $parts ) ) {
				$parts = array();
			}
		}
		$ids = array();
		foreach ( $parts as $part ) {
			$id = absint( $part );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Public post types only.
	 *
	 * @param mixed $value Raw value.
	 * @return array<int,string>
	 */
	private static function post_types( $value ) {
		$public = get_post_types( array( 'public' => true ) );
		if ( ! is_array( $value ) ) {
			return array( 'post', 'page' );
		}
		$clean = array();
		foreach ( $value as $type ) {
			$key = sanitize_key( (string) $type );
			if ( in_array( $key, $public, true ) ) {
				$clean[] = $key;
			}
		}
		return array_values( array_unique( $clean ) );
	}

	/**
	 * Month 1-12.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $fallback Fallback.
	 * @return int
	 */
	private static function month( $value, $fallback ) {
		$month = absint( $value );
		if ( $month < 1 || $month > 12 ) {
			return (int) $fallback;
		}
		return $month;
	}

	/**
	 * A real day for that month. 2024 keeps 29 February valid.
	 *
	 * @param int   $month    Month.
	 * @param mixed $value    Raw day.
	 * @param int   $fallback Fallback.
	 * @return int
	 */
	private static function day( $month, $value, $fallback ) {
		$day = absint( $value );
		if ( ! checkdate( $month, $day, 2024 ) ) {
			return (int) $fallback;
		}
		return $day;
	}
}
