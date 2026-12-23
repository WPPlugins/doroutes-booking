<?php
/**
 * The [doroutes_booking] shortcode.
 *
 * @package DoRoutes\Booking
 */

namespace DoRoutes\Booking;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the booking form.
 */
class Shortcode {
	/**
	 * Gives the booking element for the saved settings and loads the bundle, or nothing before the site is connected.
	 */
	public static function render(): string {
		$settings = (array) get_option( Settings::OPTION, array() );
		if ( empty( $settings['tenant_key'] ) || empty( $settings['slug'] ) ) {
			return '';
		}
		$api = Settings::api();
		wp_enqueue_script_module( 'doroutes-booking', $api . '/booking/v1/booking.js', array(), null );
		$attributes = array(
			'slug'    => $settings['slug'],
			'api'     => $api,
			'colour'  => $settings['colour'] ?? '',
			'radius'  => isset( $settings['radius'] ) && '' !== $settings['radius'] ? (string) $settings['radius'] : '',
			'font'    => $settings['font'] ?? '',
			'privacy' => (string) get_privacy_policy_url(),
		);
		$html       = '<doroutes-booking';
		foreach ( $attributes as $name => $value ) {
			if ( '' !== $value ) {
				$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
		}
		if ( ! empty( $settings['inherit_font'] ) ) {
			$html .= ' inherit-font';
		}
		if ( ! empty( $settings['css'] ) ) {
			$html .= ' css="' . esc_attr( $settings['css'] ) . '"';
		}
		return $html . '></doroutes-booking>';
	}
}
