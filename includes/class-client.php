<?php
/**
 * Calls the DoRoutes API.
 *
 * @package DoRoutes\Booking
 */

namespace DoRoutes\Booking;

defined( 'ABSPATH' ) || exit;

/**
 * The DoRoutes API, called with the firm's API key.
 */
class Client {
	/**
	 * Builds a client for the API at base, using key.
	 *
	 * @param string $base The API's address.
	 * @param string $key  The firm's API key.
	 */
	public function __construct( private string $base, private string $key ) {}

	/**
	 * Gives the public key of the business with slug.
	 *
	 * @param string $slug The business's slug.
	 * @return string|\WP_Error
	 */
	public function tenant_key( string $slug ) {
		$answer = $this->call( 'GET', '/v1/tenants/' . rawurlencode( $slug ) );
		if ( is_wp_error( $answer ) ) {
			return 'not_found' === $answer->get_error_code()
				/* translators: %s: the business's slug. */
				? new \WP_Error( 'not_found', sprintf( __( 'No DoRoutes business has the slug %s', 'doroutes-booking' ), $slug ) )
				: $answer;
		}
		return (string) ( $answer['tenant']['key'] ?? '' );
	}

	/**
	 * Connects the site with its booking page and addresses, and gives the connection answered: live, or waiting for
	 * proof of its domains.
	 *
	 * @param string   $tenant_key The business's public key.
	 * @param string   $page_url   The booking page.
	 * @param string[] $origins    The site's addresses.
	 * @return array|\WP_Error
	 */
	public function connect( string $tenant_key, string $page_url, array $origins ) {
		return $this->call(
			'PUT',
			'/v1/admin/website-connection',
			$tenant_key,
			array(
				'page_url' => $page_url,
				'origins'  => $origins,
			)
		);
	}

	/**
	 * Gives the connection: whether it is live, and the save waiting for proof.
	 *
	 * @param string $tenant_key The business's public key.
	 * @return array|\WP_Error
	 */
	public function connection( string $tenant_key ) {
		return $this->call( 'GET', '/v1/admin/website-connection', $tenant_key );
	}

	/**
	 * Looks for the waiting save's DNS records now, and gives the connection after.
	 *
	 * @param string $tenant_key The business's public key.
	 * @return array|\WP_Error
	 */
	public function check( string $tenant_key ) {
		return $this->call( 'POST', '/v1/admin/website-connection/check', $tenant_key );
	}

	/**
	 * Disconnects the site.
	 *
	 * @param string $tenant_key The business's public key.
	 * @return true|\WP_Error
	 */
	public function disconnect( string $tenant_key ) {
		$answer = $this->call( 'DELETE', '/v1/admin/website-connection', $tenant_key );
		return is_wp_error( $answer ) ? $answer : true;
	}

	/**
	 * Calls the API and gives its JSON answer, or an error with the API's message, or "unreachable".
	 *
	 * @param string     $method     The HTTP method.
	 * @param string     $path       The path.
	 * @param string     $tenant_key The business's public key, or empty.
	 * @param array|null $body       The JSON body, or null.
	 * @return array|\WP_Error
	 */
	private function call( string $method, string $path, string $tenant_key = '', ?array $body = null ) {
		$headers = array( 'Accept' => 'application/json' );
		if ( '' !== $tenant_key ) {
			$headers['Authorization'] = 'Bearer ' . $this->key;
			$headers['X-Tenant-Key']  = $tenant_key;
		}
		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => $headers,
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$response    = wp_remote_request( $this->base . $path, $args );
		$unreachable = new \WP_Error( 'unreachable', __( "DoRoutes couldn't be reached", 'doroutes-booking' ) );
		if ( is_wp_error( $response ) ) {
			return $unreachable;
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$answer = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$answer = is_array( $answer ) ? $answer : array();
		if ( $status >= 500 || 0 === $status ) {
			return $unreachable;
		}
		if ( 404 === $status ) {
			return new \WP_Error( 'not_found', (string) ( $answer['error']['message'] ?? '' ) );
		}
		if ( $status >= 400 ) {
			return new \WP_Error( 'refused', (string) ( $answer['error']['message'] ?? __( 'DoRoutes refused the request', 'doroutes-booking' ) ) );
		}
		return $answer;
	}
}
