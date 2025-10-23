<?php
/**
 * Booking flow controller.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Booking {
	protected $api;

	public function __construct( $api_client ) {
		$this->api = $api_client;
	}

	public function handle_sell( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$response = $this->api->sell_journeys( is_array( $params ) ? $params : array() );
		return $this->wrap( $response );
	}

	public function handle_contacts( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$response = $this->api->update_contacts( is_array( $params ) ? $params : array() );
		return $this->wrap( $response );
	}

	public function handle_passengers( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$response = $this->api->update_passengers( is_array( $params ) ? $params : array() );
		return $this->wrap( $response );
	}

	public function handle_ssr( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}
		$avail = $this->api->get_ssr_availability( $params );
		if ( is_wp_error( $avail ) ) {
			return travgo_flight_error_to_response( $avail );
		}
		if ( ! empty( $params['sell'] ) ) {
			$sell = $this->api->sell_ssrs( $params['sell'] );
			return $this->wrap( $sell );
		}
		return new WP_REST_Response( $avail, 200 );
	}

	public function handle_seat( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}
		$avail = $this->api->get_seat_availability( $params );
		if ( is_wp_error( $avail ) ) {
			return travgo_flight_error_to_response( $avail );
		}
		if ( ! empty( $params['assign'] ) ) {
			$assign = $this->api->assign_seats( $params['assign'] );
			return $this->wrap( $assign );
		}
		return new WP_REST_Response( $avail, 200 );
	}

	public function handle_commit( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$response = $this->api->commit_booking( is_array( $params ) ? $params : array() );
		return $this->wrap( $response );
	}

	public function handle_issue( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$response = $this->api->issued( is_array( $params ) ? $params : array() );
		return $this->wrap( $response );
	}

	public function handle_get_booking( WP_REST_Request $request ) {
		$pnr = sanitize_text_field( (string) $request->get_param( 'pnr' ) );
		$payload = array(
			'pnr' => $pnr,
		);
		$response = $this->api->get_booking( $payload );
		return $this->wrap( $response );
	}

	protected function wrap( $response ) {
		if ( is_wp_error( $response ) ) {
			return travgo_flight_error_to_response( $response );
		}
		return new WP_REST_Response( $response, 200 );
	}
}
