<?php
/**
 * Disconnects the site and removes the plugin's settings.
 *
 * @package DoRoutes\Booking
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-client.php';
require_once __DIR__ . '/includes/class-connector.php';

DoRoutes\Booking\Connector::disconnect( (array) get_option( DoRoutes\Booking\Settings::OPTION, array() ) );
delete_option( DoRoutes\Booking\Settings::OPTION );
delete_option( DoRoutes\Booking\Settings::KEY_OPTION );
delete_transient( DoRoutes\Booking\Connector::STATUS_TRANSIENT );
