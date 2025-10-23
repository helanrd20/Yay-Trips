<?php
/**
 * Search and pricing flow controller.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Search {
	protected $api;
	protected $cache;

	public function __construct( $api_client, $cache ) {
		$this->api   = $api_client;
		$this->cache = $cache;
	}

	public function handle_search( WP_REST_Request $request ) {
		$params = $this->sanitize_search_params( $request->get_json_params() );
		$payload = array(
			'journey_list'   => $params['journey_list'],
			'adult'          => $params['adult'],
			'child'          => $params['child'],
			'infant'         => $params['infant'],
			'cabin_class'    => $params['cabin_class'],
			'provider'       => $params['provider'],
			'is_combo_price' => $params['is_combo_price'],
		);
		if ( ! empty( $params['carrier_codes'] ) ) {
			$payload['carrier_codes'] = $params['carrier_codes'];
		}
		$response = $this->api->search( $payload );
		if ( is_wp_error( $response ) ) {
			return travgo_flight_error_to_response( $response );
		}
		return new WP_REST_Response( $response, 200 );
	}

	public function handle_price( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$payload  = is_array( $params ) ? $params : array();
		$response = $this->api->get_price_itinerary( $payload );
		if ( is_wp_error( $response ) ) {
			return travgo_flight_error_to_response( $response );
		}
		return new WP_REST_Response( $response, 200 );
	}

	protected function sanitize_search_params( $params ) {
		$params = is_array( $params ) ? $params : array();
		$journey_list = array();
		if ( ! empty( $params['journey_list'] ) && is_array( $params['journey_list'] ) ) {
			foreach ( $params['journey_list'] as $j ) {
				$journey_list[] = array(
					'origin'         => isset( $j['origin'] ) ? sanitize_text_field( $j['origin'] ) : '',
					'destination'    => isset( $j['destination'] ) ? sanitize_text_field( $j['destination'] ) : '',
					'departure_date' => isset( $j['departure_date'] ) ? sanitize_text_field( $j['departure_date'] ) : '',
				);
			}
		}
		return array(
			'journey_list'   => $journey_list,
			'adult'          => isset( $params['adult'] ) ? max( 0, (int) $params['adult'] ) : 1,
			'child'          => isset( $params['child'] ) ? max( 0, (int) $params['child'] ) : 0,
			'infant'         => isset( $params['infant'] ) ? max( 0, (int) $params['infant'] ) : 0,
			'cabin_class'    => isset( $params['cabin_class'] ) ? sanitize_text_field( $params['cabin_class'] ) : 'Y',
			'provider'       => isset( $params['provider'] ) ? sanitize_text_field( $params['provider'] ) : travgo_flight_get_option( 'default_provider', 'amadeus' ),
			'is_combo_price' => ! empty( $params['is_combo_price'] ) ? 1 : (int) travgo_flight_get_option( 'combo_default', 1 ),
			'carrier_codes'  => isset( $params['carrier_codes'] ) && is_array( $params['carrier_codes'] ) ? array_map( 'sanitize_text_field', $params['carrier_codes'] ) : array(),
		);
	}
}
