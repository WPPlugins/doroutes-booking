<?php
/**
 * The plugin's settings and its settings page.
 *
 * @package DoRoutes\Booking
 */

namespace DoRoutes\Booking;

defined( 'ABSPATH' ) || exit;

/**
 * Settings → DoRoutes.
 */
class Settings {
	const OPTION       = 'doroutes_booking_settings';
	const KEY_OPTION   = 'doroutes_booking_key';
	const PAGE         = 'doroutes-booking';
	const CHECK_ACTION = 'doroutes_booking_check';
	const API          = 'https://api.doroutes.com';
	const GUIDE        = 'https://doroutes.com/guide/wordpress';

	/**
	 * Gives the DoRoutes API's address: DOROUTES_BOOKING_API when wp-config.php defines it, else the live API.
	 */
	public static function api(): string {
		return defined( 'DOROUTES_BOOKING_API' ) ? rtrim( (string) constant( 'DOROUTES_BOOKING_API' ), '/' ) : self::API;
	}

	/**
	 * Adds the settings page and registers the settings.
	 */
	public static function register(): void {
		add_action(
			'admin_menu',
			function () {
				add_options_page( 'DoRoutes', 'DoRoutes', 'manage_options', self::PAGE, array( self::class, 'render_page' ) );
			}
		);
		add_action(
			'admin_init',
			function () {
				register_setting(
					self::PAGE,
					self::OPTION,
					array(
						'type'              => 'array',
						'sanitize_callback' => array( self::class, 'sanitize' ),
						'default'           => array(),
					)
				);
			}
		);
		add_action(
			'admin_post_' . self::CHECK_ACTION,
			function () {
				self::handle_check();
				exit;
			}
		);
	}

	/**
	 * Looks for the waiting save's DNS records now, for a signed-in administrator, and returns to the settings page.
	 */
	public static function handle_check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'doroutes-booking' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::CHECK_ACTION );
		$outcome = Connector::check( (array) get_option( self::OPTION, array() ) );
		if ( is_wp_error( $outcome ) ) {
			add_settings_error( self::OPTION, $outcome->get_error_code(), $outcome->get_error_message() );
		} else {
			self::notice( $outcome );
		}
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&settings-updated=true' ) );
	}

	/**
	 * Notes the connection state for the settings page: connected, or waiting for proof.
	 *
	 * @param array $state The connection state.
	 */
	private static function notice( array $state ): void {
		if ( 'waiting' === $state['status'] ) {
			add_settings_error( self::OPTION, 'waiting', __( "Waiting for proof of your website's domain", 'doroutes-booking' ), 'warning' );
			return;
		}
		add_settings_error( self::OPTION, 'connected', __( 'Connected to DoRoutes', 'doroutes-booking' ), 'success' );
	}

	/**
	 * Cleans the submitted settings once per submission, and passes its own result through: WordPress cleans that again
	 * when the option is first added.
	 *
	 * @param mixed $input The submitted settings.
	 */
	public static function sanitize( $input ): array {
		static $done = array();
		$input       = is_array( $input ) ? wp_unslash( $input ) : array();
		if ( in_array( $input, $done, true ) ) {
			return $input;
		}
		$seen = md5( (string) wp_json_encode( $input ) );
		if ( ! isset( $done[ $seen ] ) ) {
			$done[ $seen ] = self::clean_and_connect( $input );
		}
		return $done[ $seen ];
	}

	/**
	 * Cleans the settings, keeps a new API key and connects the site, noting the outcome for the settings page.
	 *
	 * @param array $input The submitted settings.
	 */
	private static function clean_and_connect( array $input ): array {
		$saved = (array) get_option( self::OPTION, array() );
		self::keep_key( (string) ( $input['key'] ?? '' ) );
		$origins = self::clean_origins( (string) ( $input['origins'] ?? '' ) );
		if ( is_wp_error( $origins ) ) {
			add_settings_error( self::OPTION, 'origins', $origins->get_error_message() );
			$origins = $saved['origins'] ?? array();
		}
		$cleaned = array(
			'slug'         => preg_replace( '/[^a-z0-9-]/', '', strtolower( trim( (string) ( $input['slug'] ?? '' ) ) ) ),
			'origins'      => $origins,
			'page_id'      => absint( $input['page_id'] ?? 0 ),
			'colour'       => self::clean_colour( (string) ( $input['colour'] ?? '' ) ),
			'radius'       => self::clean_radius( (string) ( $input['radius'] ?? '' ) ),
			'font'         => self::clean_font( (string) ( $input['font'] ?? '' ) ),
			'inherit_font' => ! empty( $input['inherit_font'] ),
			'css'          => self::clean_css( (string) ( $input['css'] ?? '' ) ),
			'tenant_key'   => (string) ( $saved['tenant_key'] ?? '' ),
		);
		$outcome = Connector::connect( $cleaned );
		if ( is_wp_error( $outcome ) ) {
			$message = 'unreachable' === $outcome->get_error_code()
				? __( "Saved, but DoRoutes couldn't be reached. Save again to connect.", 'doroutes-booking' )
				: $outcome->get_error_message();
			add_settings_error( self::OPTION, $outcome->get_error_code(), $message );
			return $cleaned;
		}
		$cleaned['tenant_key'] = $outcome['tenant_key'];
		self::notice( $outcome );
		return $cleaned;
	}

	/**
	 * Gives the website addresses, one per line, as lower-case https origins, once each.
	 *
	 * @param string $text The addresses, one per line.
	 * @return string[]|\WP_Error
	 */
	public static function clean_origins( string $text ) {
		$origins = array();
		foreach ( preg_split( '/\R/', $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = wp_parse_url( $line );
			if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) ||
				'' !== trim( $parts['path'] ?? '', '/' ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
				return new \WP_Error( 'origins', __( 'Each website address must be https:// and a host only, like https://www.example.co.uk', 'doroutes-booking' ) );
			}
			$origin = 'https://' . strtolower( $parts['host'] ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
			if ( ! in_array( $origin, $origins, true ) ) {
				$origins[] = $origin;
			}
		}
		return $origins;
	}

	/**
	 * Gives the origin of the site's address, with its port when it has one.
	 *
	 * @param string $home The site's address.
	 */
	public static function site_origin( string $home ): string {
		$parts = wp_parse_url( $home );
		return ( $parts['scheme'] ?? 'https' ) . '://' . strtolower( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}

	/**
	 * Gives a #rrggbb colour in lower case, or empty.
	 *
	 * @param string $colour The colour typed.
	 */
	public static function clean_colour( string $colour ): string {
		$colour = strtolower( trim( $colour ) );
		return preg_match( '/^#[0-9a-f]{6}$/', $colour ) ? $colour : '';
	}

	/**
	 * Gives the corner radius between 0 and 24 px, or empty.
	 *
	 * @param string $radius The radius typed.
	 * @return int|string
	 */
	public static function clean_radius( string $radius ) {
		if ( '' === trim( $radius ) ) {
			return '';
		}
		return max( 0, min( 24, (int) $radius ) );
	}

	/**
	 * Gives a font family list without anything that could end the CSS value.
	 *
	 * @param string $font The font typed.
	 */
	public static function clean_font( string $font ): string {
		return trim( preg_replace( '/[^A-Za-z0-9 ,\'"-]/', '', explode( ';', $font )[0] ) );
	}

	/**
	 * Gives the custom CSS without any "<".
	 *
	 * @param string $css The CSS typed.
	 */
	public static function clean_css( string $css ): string {
		return trim( str_replace( '<', '', $css ) );
	}

	/**
	 * Saves a new API key, not autoloaded; an empty field keeps the saved one.
	 *
	 * @param string $key The key typed.
	 */
	public static function keep_key( string $key ): void {
		$key = trim( $key );
		if ( '' !== $key ) {
			update_option( self::KEY_OPTION, $key, false );
		}
	}

	/**
	 * Gives the saved API key's last four characters, or empty.
	 */
	public static function key_ending(): string {
		$key = (string) get_option( self::KEY_OPTION, '' );
		return '' === $key ? '' : substr( $key, -4 );
	}

	/**
	 * Says whether a domain's record was found, is held by another account, or isn't there yet.
	 *
	 * @param array $domain The domain's proof as the API answers it.
	 */
	private static function proof_label( array $domain ): string {
		if ( ! empty( $domain['verified'] ) ) {
			return __( 'Found', 'doroutes-booking' );
		}
		if ( ! empty( $domain['taken'] ) ) {
			return __( 'Connected to another DoRoutes account', 'doroutes-booking' );
		}
		return __( 'Not found yet', 'doroutes-booking' );
	}

	/**
	 * Prints the settings page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = (array) get_option( self::OPTION, array() );
		$origins  = $settings['origins'] ?? array();
		if ( empty( $origins ) ) {
			$origins = array( self::site_origin( home_url() ) );
		}
		$state  = Connector::state( $settings );
		$labels = array(
			'connected'     => __( 'Connected', 'doroutes-booking' ),
			'waiting'       => __( 'Waiting for proof', 'doroutes-booking' ),
			'not_connected' => __( 'Not connected', 'doroutes-booking' ),
			'unknown'       => __( "DoRoutes couldn't be reached", 'doroutes-booking' ),
		);
		$name   = static fn( string $field ): string => self::OPTION . '[' . $field . ']';
		$ending = self::key_ending();
		?>
		<div class="wrap">
			<h1><img src="<?php echo esc_url( plugins_url( 'assets/mark.svg', __DIR__ ) ); ?>" alt="" width="32" height="32" style="vertical-align:middle;margin-right:8px"> DoRoutes</h1>
			<p><strong><?php echo esc_html( $labels[ $state['status'] ] ?? '' ); ?></strong> · <a href="<?php echo esc_url( self::GUIDE ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Help', 'doroutes-booking' ); ?></a></p>
			<?php if ( 'waiting' === $state['status'] ) : ?>
				<table class="widefat striped" id="doroutes-proof">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Domain', 'doroutes-booking' ); ?></th>
							<th><?php esc_html_e( 'TXT record', 'doroutes-booking' ); ?></th>
							<th><?php esc_html_e( 'Value', 'doroutes-booking' ); ?></th>
							<th><?php esc_html_e( 'Status', 'doroutes-booking' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $state['domains'] as $domain ) : ?>
							<tr>
								<td><?php echo esc_html( (string) ( $domain['domain'] ?? '' ) ); ?></td>
								<td><code><?php echo esc_html( (string) ( $domain['txt_name'] ?? '' ) ); ?></code></td>
								<td><code><?php echo esc_html( (string) ( $domain['txt_value'] ?? '' ) ); ?></code></td>
								<td><?php echo esc_html( self::proof_label( $domain ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( self::CHECK_ACTION ); ?>
					<input type="hidden" name="action" value="<?php echo esc_attr( self::CHECK_ACTION ); ?>">
					<p><button type="submit" class="button"><?php esc_html_e( 'Check now', 'doroutes-booking' ); ?></button></p>
				</form>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="doroutes-slug"><?php esc_html_e( 'Slug', 'doroutes-booking' ); ?></label></th>
						<td><input id="doroutes-slug" type="text" class="regular-text" name="<?php echo esc_attr( $name( 'slug' ) ); ?>" value="<?php echo esc_attr( $settings['slug'] ?? '' ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-key"><?php esc_html_e( 'API key', 'doroutes-booking' ); ?></label></th>
						<td><input id="doroutes-key" type="password" class="regular-text" autocomplete="off" name="<?php echo esc_attr( $name( 'key' ) ); ?>" value=""
							<?php
							if ( '' !== $ending ) {
								/* translators: %s: the API key's last four characters. */
								echo ' placeholder="' . esc_attr( sprintf( __( 'Key ending %s', 'doroutes-booking' ), $ending ) ) . '"';
							}
							?>
						></td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-origins"><?php esc_html_e( 'Website addresses', 'doroutes-booking' ); ?></label></th>
						<td><textarea id="doroutes-origins" class="large-text code" rows="3" name="<?php echo esc_attr( $name( 'origins' ) ); ?>"><?php echo esc_textarea( implode( "\n", $origins ) ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-page"><?php esc_html_e( 'Booking page', 'doroutes-booking' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'id'                => 'doroutes-page',
									'name'              => esc_attr( $name( 'page_id' ) ),
									'selected'          => (int) ( $settings['page_id'] ?? 0 ),
									'show_option_none'  => esc_html__( '—', 'doroutes-booking' ),
									'option_none_value' => '0',
								)
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-colour"><?php esc_html_e( 'Colour', 'doroutes-booking' ); ?></label></th>
						<td><input id="doroutes-colour" type="text" class="code" size="9" maxlength="7" placeholder="#1e4634" name="<?php echo esc_attr( $name( 'colour' ) ); ?>" value="<?php echo esc_attr( $settings['colour'] ?? '' ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-radius"><?php esc_html_e( 'Corner radius', 'doroutes-booking' ); ?></label></th>
						<td><input id="doroutes-radius" type="number" min="0" max="24" class="small-text" name="<?php echo esc_attr( $name( 'radius' ) ); ?>" value="<?php echo esc_attr( (string) ( $settings['radius'] ?? '' ) ); ?>"> px</td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-font"><?php esc_html_e( 'Font', 'doroutes-booking' ); ?></label></th>
						<td>
							<input id="doroutes-font" type="text" class="regular-text" name="<?php echo esc_attr( $name( 'font' ) ); ?>" value="<?php echo esc_attr( $settings['font'] ?? '' ); ?>">
							<p><label><input type="checkbox" name="<?php echo esc_attr( $name( 'inherit_font' ) ); ?>" value="1" <?php checked( ! empty( $settings['inherit_font'] ) ); ?>> <?php esc_html_e( "Use the site's font", 'doroutes-booking' ); ?></label></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="doroutes-css"><?php esc_html_e( 'Custom CSS', 'doroutes-booking' ); ?></label></th>
						<td><textarea id="doroutes-css" class="large-text code" rows="6" name="<?php echo esc_attr( $name( 'css' ) ); ?>"><?php echo esc_textarea( $settings['css'] ?? '' ); ?></textarea></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
