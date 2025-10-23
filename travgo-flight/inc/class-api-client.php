<?php
/**
 * API client using WordPress HTTP API.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Api_Client {
	/**
	 * Session manager.
	 *
	 * @var Travgo_Flight_Session
	 */
	protected $session;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->session = new Travgo_Flight_Session();
	}

	/**
	 * Get base URL for an action group.
	 *
	 * @param string $group session|account|content|booking_airline|printout
	 * @return string
	 */
	protected function get_base_url( $group ) {
		$env = travgo_flight_get_option( 'environment', 'dev' );
		if ( 'printout' === $group ) {
			return ( 'prod' === $env ) ? 'https://api.travgo.com/printout' : 'https://apiinternal.travgo.com/printout';
		}
		if ( 'prod' === $env ) {
			// Production base - according to spec this may be api.tiket.info or api.travgo.com.
			return 'https://api.travgo.com/';
		}
		return 'https://development.travgo.com/';
	}

	/**
	 * Build full endpoint URL by action group.
	 *
	 * @param string $group action group.
	 * @param string $path  endpoint path without leading slash.
	 * @return string
	 */
	protected function build_url( $group, $path ) {
		$base = $this->get_base_url( $group );
		if ( rtrim( $base, '/' ) === 'https://apiinternal.travgo.com/printout' || rtrim( $base, '/' ) === 'https://api.travgo.com/printout' ) {
			return $base; // printout is full URL per spec.
		}
		return trailingslashit( $base ) . ltrim( $path, '/' );
	}

	/**
	 * Signin to obtain signature.
	 *
	 * @return array|WP_Error Response envelope.
	 */
	public function signin() {
		$user     = travgo_flight_get_option( 'api_user', '' );
		$password = travgo_flight_get_option( 'api_password', '' );
		$api_key  = travgo_flight_get_option( 'api_key', '' );

		$payload = array(
			'user'     => $user,
			'password' => $password,
			'api_key'  => $api_key,
		);

		$headers = array(
			'Accept'       => 'application/json',
			'Content-Type' => 'application/json',
			'action'       => 'signin',
		);

		$url  = $this->build_url( 'session', 'session' );
		$resp = $this->request( $url, $headers, $payload );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}
		if ( isset( $resp['response']['signature'] ) ) {
			// Cache signature for ~18 minutes.
			$this->session->set_signature( $resp['response']['signature'], 1080 );
		}
		return $resp;
	}

	/**
	 * Signout and clear signature.
	 */
	public function signout() {
		$headers = $this->build_headers( 'session', 'signout' );
		$url     = $this->build_url( 'session', 'session' );
		$resp    = $this->request( $url, $headers, array() );
		$this->session->clear_signature();
		return $resp;
	}

	/**
	 * Build headers for an action.
	 *
	 * @param string $group        action group (session/account/content/booking/printout mapping).
	 * @param string $action_name  action header value.
	 * @return array
	 */
	protected function build_headers( $group, $action_name ) {
		$headers = array(
			'Accept'       => 'application/json',
			'Content-Type' => 'application/json',
			'action'       => $action_name,
		);
		if ( 'signin' !== $action_name ) {
			$state = $this->session->get_signature_state();
			if ( ! empty( $state['signature'] ) ) {
				$headers['signature'] = $state['signature'];
			}
		}
		return $headers;
	}

	/**
	 * Perform HTTP request with JSON body.
	 *
	 * @param string $url     Endpoint URL.
	 * @param array  $headers Headers.
	 * @param array  $payload Body.
	 * @param bool   $retry   Internal retry flag.
	 * @return array|WP_Error
	 */
	protected function request( $url, $headers, $payload = array(), $retry = true ) {
		$args = array(
			'timeout'   => 20,
			'headers'   => $headers,
			'body'      => wp_json_encode( $payload ),
			'sslverify' => true,
		);
		$response = wp_remote_post( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code    = (int) wp_remote_retrieve_response_code( $response );
		$body    = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $body, true );

		if ( 401 === $code && $retry ) {
			// Signature expired, try to signin once and retry.
			$this->signin();
			return $this->request( $url, $this->inject_signature( $headers ), $payload, false );
		}

		if ( null === $decoded ) {
			return new WP_Error( $code ?: 500, __( 'Invalid response from server.', 'travgo-flight' ) );
		}

		if ( isset( $decoded['error_code'] ) && 0 !== (int) $decoded['error_code'] ) {
			return new WP_Error( (int) $decoded['error_code'], isset( $decoded['error_msg'] ) ? $decoded['error_msg'] : __( 'API error', 'travgo-flight' ) );
		}

		return $decoded;
	}

	/**
	 * Inject current signature into headers.
	 */
	protected function inject_signature( $headers ) {
		$state = $this->session->get_signature_state();
		if ( ! empty( $state['signature'] ) ) {
			$headers['signature'] = $state['signature'];
		}
		return $headers;
	}

	// ===== Content endpoints ===== //

	public function get_destination_list( $provider_type = 'airline' ) {
		$headers = $this->build_headers( 'content', 'get_destination_list' );
		$url     = $this->build_url( 'content', 'content' );
		$payload = array(
			'provider_type' => $provider_type,
		);
		return $this->request( $url, $headers, $payload );
	}

	public function get_carriers() {
		$headers = $this->build_headers( 'content', 'get_carriers' );
		$url     = $this->build_url( 'content', 'content' );
		return $this->request( $url, $headers, array() );
	}

	public function get_carrier_providers() {
		$headers = $this->build_headers( 'content', 'get_carrier_providers' );
		$url     = $this->build_url( 'content', 'content' );
		return $this->request( $url, $headers, array() );
	}

	// ===== Account ===== //

	public function get_balance() {
		$headers = $this->build_headers( 'account', 'get_balance' );
		$url     = $this->build_url( 'account', 'account' );
		return $this->request( $url, $headers, array() );
	}

	// ===== Booking Airline ===== //

	public function search( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'search' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_price_itinerary( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_price_itinerary' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_fare_rules( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_fare_rules' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function sell_journeys( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'sell_journeys' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function update_contacts( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'update_contacts' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_ff_availability( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_ff_availability' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function update_passengers( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'update_passengers' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_ssr_availability( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_ssr_availability' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function sell_ssrs( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'sell_ssrs' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_seat_availability( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_seat_availability' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function assign_seats( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'assign_seats' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function commit_booking( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'commit_booking' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function issued( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'issued' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_booking( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_booking' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_reschedule_availability( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_reschedule_availability' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function sell_reschedule( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'sell_reschedule' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_post_ssr_availability( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_post_ssr_availability' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function sell_post_ssrs( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'sell_post_ssrs' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_post_seat_availability( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_post_seat_availability' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function assign_post_seats( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'assign_post_seats' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function update_booking( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'update_booking' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function pre_refund_login_list( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'pre_refund_login_list' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function get_refund_booking( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'get_refund_booking' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	public function cancel( $payload ) {
		$headers = $this->build_headers( 'booking_airline', 'cancel' );
		$url     = $this->build_url( 'booking_airline', 'booking/airline' );
		return $this->request( $url, $headers, $payload );
	}

	// ===== Printout ===== //

	public function get_printout_list( $payload ) {
		$headers = $this->build_headers( 'printout', 'get_printout_list' );
		$url     = $this->build_url( 'printout', '' );
		return $this->request( $url, $headers, $payload );
	}
}
