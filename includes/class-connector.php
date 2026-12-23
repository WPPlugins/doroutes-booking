<?php
/**
 * Connects the site to DoRoutes.
 *
 * @package DoRoutes\Booking
 */

namespace DoRoutes\Booking;

defined( 'ABSPATH' ) || exit;

/**
 * Connecting, disconnecting, checking the proof and the connection state.
 */
class Connector {
	const STATUS_TRANSIENT = 'doroutes_booking_status';

	/**
	 * Connects the site with settings and gives the state answered with the business's public key as tenant_key.
	 *
	 * @param array $settings The cleaned settings.
	 * @return array|\WP_Error
	 */
	public static function connect( array $settings ) {
		$key  = (string) get_option( Settings::KEY_OPTION, '' );
		$page = empty( $settings['page_id'] ) ? '' : (string) get_permalink( (int) $settings['page_id'] );
		if ( '' === $key || empty( $settings['slug'] ) || empty( $settings['origins'] ) || '' === $page ) {
			return new \WP_Error( 'incomplete', __( 'Add the slug, API key, website addresses and booking page to connect', 'doroutes-booking' ) );
		}
		$client     = new Client( Settings::api(), $key );
		$tenant_key = $client->tenant_key( $settings['slug'] );
		if ( is_wp_error( $tenant_key ) ) {
			return $tenant_key;
		}
		$answer = $client->connect( $tenant_key, $page, $settings['origins'] );
		if ( is_wp_error( $answer ) ) {
			delete_transient( self::STATUS_TRANSIENT );
			return $answer;
		}
		return array_merge( array( 'tenant_key' => $tenant_key ), self::keep( $answer ) );
	}

	/**
	 * Disconnects the site, when it has what it needs to.
	 *
	 * @param array $settings The saved settings.
	 */
	public static function disconnect( array $settings ): void {
		$key = (string) get_option( Settings::KEY_OPTION, '' );
		if ( '' === $key || empty( $settings['tenant_key'] ) ) {
			return;
		}
		( new Client( Settings::api(), $key ) )->disconnect( $settings['tenant_key'] );
		delete_transient( self::STATUS_TRANSIENT );
	}

	/**
	 * Gives the connection state, kept for five minutes: status connected, waiting, not_connected or unknown, and the
	 * domains of the save waiting for proof.
	 *
	 * @param array $settings The saved settings.
	 */
	public static function state( array $settings ): array {
		$kept = get_transient( self::STATUS_TRANSIENT );
		if ( is_array( $kept ) && isset( $kept['status'] ) ) {
			return $kept;
		}
		$key = (string) get_option( Settings::KEY_OPTION, '' );
		if ( '' === $key || empty( $settings['tenant_key'] ) ) {
			return self::plain( 'not_connected' );
		}
		$answer = ( new Client( Settings::api(), $key ) )->connection( $settings['tenant_key'] );
		return is_wp_error( $answer ) ? self::plain( 'unknown' ) : self::keep( $answer );
	}

	/**
	 * Looks for the waiting save's DNS records now, and gives the state after.
	 *
	 * @param array $settings The saved settings.
	 * @return array|\WP_Error
	 */
	public static function check( array $settings ) {
		$key = (string) get_option( Settings::KEY_OPTION, '' );
		if ( '' === $key || empty( $settings['tenant_key'] ) ) {
			return new \WP_Error( 'not_connected', __( 'Save the settings to connect first', 'doroutes-booking' ) );
		}
		$answer = ( new Client( Settings::api(), $key ) )->check( $settings['tenant_key'] );
		return is_wp_error( $answer ) ? $answer : self::keep( $answer );
	}

	/**
	 * Keeps the state the API answered for five minutes and gives it.
	 *
	 * @param array $answer The API's connection answer.
	 */
	private static function keep( array $answer ): array {
		$state = empty( $answer['pending'] )
			? self::plain( empty( $answer['connected'] ) ? 'not_connected' : 'connected' )
			: array(
				'status'  => 'waiting',
				'domains' => (array) ( $answer['pending']['domains'] ?? array() ),
			);
		set_transient( self::STATUS_TRANSIENT, $state, 5 * MINUTE_IN_SECONDS );
		return $state;
	}

	/**
	 * A state with no domains waiting.
	 *
	 * @param string $status The status.
	 */
	private static function plain( string $status ): array {
		return array(
			'status'  => $status,
			'domains' => array(),
		);
	}
}
