<?php
/**
 * Plugin Name:       DoRoutes Booking
 * Plugin URI:        https://doroutes.com
 * Description:       Takes bookings on your website with your DoRoutes quote form, by the [doroutes_booking] shortcode.
 * Version:           1.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            rm-rf software ltd
 * Author URI:        https://rmrfsoftware.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       doroutes-booking
 *
 * @package DoRoutes\Booking
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-client.php';
require_once __DIR__ . '/includes/class-connector.php';
require_once __DIR__ . '/includes/class-shortcode.php';

use DoRoutes\Booking\Connector;
use DoRoutes\Booking\Settings;
use DoRoutes\Booking\Shortcode;

add_shortcode( 'doroutes_booking', array( Shortcode::class, 'render' ) );

if ( is_admin() ) {
	Settings::register();
}

register_activation_hook(
	__FILE__,
	function () {
		$settings = (array) get_option( Settings::OPTION, array() );
		$outcome  = Connector::connect( $settings );
		if ( ! is_wp_error( $outcome ) ) {
			$settings['tenant_key'] = $outcome['tenant_key'];
			update_option( Settings::OPTION, $settings );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		Connector::disconnect( (array) get_option( Settings::OPTION, array() ) );
	}
);
