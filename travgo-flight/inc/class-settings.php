<?php
/**
 * Settings page and option handling.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Settings {
	const OPTION_KEY = 'travgo_flight_options';

	/**
	 * Register menu page.
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Travgo Flight', 'travgo-flight' ),
			__( 'Travgo Flight', 'travgo-flight' ),
			'manage_options',
			'travgo_flight',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register settings and defaults.
	 */
	public static function register_settings() {
		self::maybe_seed_defaults();

		register_setting(
			'travgo_flight_group',
			self::OPTION_KEY,
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_options' ),
			)
		);
	}

	/**
	 * Seed default test credentials for quick start if not set.
	 */
	public static function maybe_seed_defaults() {
		$options = get_option( self::OPTION_KEY );
		if ( false === $options || ! is_array( $options ) ) {
			$options = array();
		}
		$defaults = array(
			'api_user'       => 'yaytrips.api',
			'api_password'   => 'r6b9^PC[yw&u22[SSq11ra',
			'api_key'        => '39a5fdf8-70e5-4e1c-a389-2a4d6fad125d',
			'environment'    => 'dev',
			'default_provider' => 'amadeus',
			'combo_default'  => 1,
			'cache_ttl_destinations' => 12 * HOUR_IN_SECONDS,
			'cache_ttl_carriers'     => 12 * HOUR_IN_SECONDS,
			'cache_ttl_providers'    => 12 * HOUR_IN_SECONDS,
		);
		$changed = false;
		foreach ( $defaults as $key => $val ) {
			if ( ! isset( $options[ $key ] ) || '' === $options[ $key ] ) {
				$options[ $key ] = $val;
				$changed         = true;
			}
		}
		if ( $changed ) {
			update_option( self::OPTION_KEY, $options );
		}
	}

	/**
	 * Sanitize options.
	 *
	 * @param array $input Raw options.
	 * @return array
	 */
	public static function sanitize_options( $input ) {
		$output = array();
		$output['api_user']       = isset( $input['api_user'] ) ? sanitize_text_field( wp_unslash( $input['api_user'] ) ) : '';
		$output['api_password']   = isset( $input['api_password'] ) ? sanitize_text_field( wp_unslash( $input['api_password'] ) ) : '';
		$output['api_key']        = isset( $input['api_key'] ) ? sanitize_text_field( wp_unslash( $input['api_key'] ) ) : '';
		$env                      = isset( $input['environment'] ) ? sanitize_text_field( wp_unslash( $input['environment'] ) ) : 'dev';
		$output['environment']    = in_array( $env, array( 'dev', 'prod' ), true ) ? $env : 'dev';
		$output['default_provider'] = isset( $input['default_provider'] ) ? sanitize_text_field( wp_unslash( $input['default_provider'] ) ) : 'amadeus';
		$output['combo_default']  = isset( $input['combo_default'] ) ? (int) travgo_flight_sanitize_bool( $input['combo_default'] ) : 0;
		$output['cache_ttl_destinations'] = isset( $input['cache_ttl_destinations'] ) ? max( 600, (int) $input['cache_ttl_destinations'] ) : 12 * HOUR_IN_SECONDS;
		$output['cache_ttl_carriers']     = isset( $input['cache_ttl_carriers'] ) ? max( 600, (int) $input['cache_ttl_carriers'] ) : 12 * HOUR_IN_SECONDS;
		$output['cache_ttl_providers']    = isset( $input['cache_ttl_providers'] ) ? max( 600, (int) $input['cache_ttl_providers'] ) : 12 * HOUR_IN_SECONDS;

		return $output;
	}

	/**
	 * Render settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = get_option( self::OPTION_KEY, array() );
		$session = new Travgo_Flight_Session();
		$state   = $session->get_signature_state();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Travgo Flight Settings', 'travgo-flight' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'travgo_flight_group' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="tgf_api_user"><?php echo esc_html__( 'API User', 'travgo-flight' ); ?></label></th>
							<td>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[api_user]" id="tgf_api_user" type="text" class="regular-text" value="<?php echo esc_attr( isset( $options['api_user'] ) ? $options['api_user'] : '' ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tgf_api_password"><?php echo esc_html__( 'Password', 'travgo-flight' ); ?></label></th>
							<td>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[api_password]" id="tgf_api_password" type="password" class="regular-text" value="<?php echo esc_attr( isset( $options['api_password'] ) ? $options['api_password'] : '' ); ?>" autocomplete="new-password" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tgf_api_key"><?php echo esc_html__( 'API Key', 'travgo-flight' ); ?></label></th>
							<td>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[api_key]" id="tgf_api_key" type="text" class="regular-text" value="<?php echo esc_attr( isset( $options['api_key'] ) ? $options['api_key'] : '' ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tgf_environment"><?php echo esc_html__( 'Environment', 'travgo-flight' ); ?></label></th>
							<td>
								<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[environment]" id="tgf_environment">
									<option value="dev" <?php selected( isset( $options['environment'] ) ? $options['environment'] : 'dev', 'dev' ); ?>><?php echo esc_html__( 'Development', 'travgo-flight' ); ?></option>
									<option value="prod" <?php selected( isset( $options['environment'] ) ? $options['environment'] : 'dev', 'prod' ); ?>><?php echo esc_html__( 'Production', 'travgo-flight' ); ?></option>
								</select>
								<p class="description"><?php echo esc_html__( 'Switching to Production will require re-sign in.', 'travgo-flight' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="tgf_default_provider"><?php echo esc_html__( 'Default Provider', 'travgo-flight' ); ?></label></th>
							<td>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[default_provider]" id="tgf_default_provider" type="text" class="regular-text" value="<?php echo esc_attr( isset( $options['default_provider'] ) ? $options['default_provider'] : 'amadeus' ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Combo-Price Default', 'travgo-flight' ); ?></th>
							<td>
								<label for="tgf_combo_default">
									<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[combo_default]" id="tgf_combo_default" type="checkbox" value="1" <?php checked( ! empty( $options['combo_default'] ) ); ?> />
									<?php echo esc_html__( 'Enable combo price by default', 'travgo-flight' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Cache TTLs (seconds)', 'travgo-flight' ); ?></th>
							<td>
								<label for="tgf_cache_ttl_destinations">Destinations</label>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[cache_ttl_destinations]" id="tgf_cache_ttl_destinations" type="number" min="600" step="60" value="<?php echo esc_attr( isset( $options['cache_ttl_destinations'] ) ? (int) $options['cache_ttl_destinations'] : 43200 ); ?>" />
								<br />
								<label for="tgf_cache_ttl_carriers">Carriers</label>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[cache_ttl_carriers]" id="tgf_cache_ttl_carriers" type="number" min="600" step="60" value="<?php echo esc_attr( isset( $options['cache_ttl_carriers'] ) ? (int) $options['cache_ttl_carriers'] : 43200 ); ?>" />
								<br />
								<label for="tgf_cache_ttl_providers">Providers</label>
								<input name="<?php echo esc_attr( self::OPTION_KEY ); ?>[cache_ttl_providers]" id="tgf_cache_ttl_providers" type="number" min="600" step="60" value="<?php echo esc_attr( isset( $options['cache_ttl_providers'] ) ? (int) $options['cache_ttl_providers'] : 43200 ); ?>" />
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Session & Cache', 'travgo-flight' ); ?></h2>
			<p>
				<strong><?php echo esc_html__( 'Signature state:', 'travgo-flight' ); ?></strong>
				<?php echo esc_html( $state['valid'] ? __( 'Valid', 'travgo-flight' ) : __( 'Not signed in', 'travgo-flight' ) ); ?>
				<?php if ( $state['expires_at'] ) : ?>
					(<?php echo esc_html( sprintf( __( 'expires at %s', 'travgo-flight' ), date_i18n( 'Y-m-d H:i:s', $state['expires_at'] ) ) ); ?>)
				<?php endif; ?>
			</p>
			<p>
				<button class="button button-primary" id="tgf-test-signin" data-tgf-action="signin" aria-controls="tgf-admin-output"><?php echo esc_html__( 'Test Signin', 'travgo-flight' ); ?></button>
				<button class="button" id="tgf-clear-signature" data-tgf-action="clear_signature" aria-controls="tgf-admin-output"><?php echo esc_html__( 'Clear Signature', 'travgo-flight' ); ?></button>
				<button class="button" id="tgf-clear-caches" data-tgf-action="clear_caches" aria-controls="tgf-admin-output"><?php echo esc_html__( 'Clear Caches', 'travgo-flight' ); ?></button>
			</p>
			<pre id="tgf-admin-output" class="tgf-pre" aria-live="polite" aria-atomic="true"></pre>
		</div>
		<?php
	}
}
