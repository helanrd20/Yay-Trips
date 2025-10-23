<?php
/**
 * Content caching.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Cache {
	/** @var Travgo_Flight_Api_Client */
	protected $api;

	public function __construct( $api_client ) {
		$this->api = $api_client;
	}

	public function clear_all() {
		delete_transient( 'tgf_destinations' );
		delete_transient( 'tgf_carriers' );
		delete_transient( 'tgf_providers' );
	}

	public function get_destinations() {
		$cached = get_transient( 'tgf_destinations' );
		if ( $cached ) {
			return $cached;
		}
		$response = $this->api->get_destination_list( 'airline' );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$ttl = (int) travgo_flight_get_option( 'cache_ttl_destinations', 12 * HOUR_IN_SECONDS );
		set_transient( 'tgf_destinations', $response, $ttl );
		return $response;
	}

	public function get_carriers() {
		$cached = get_transient( 'tgf_carriers' );
		if ( $cached ) {
			return $cached;
		}
		$response = $this->api->get_carriers();
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$ttl = (int) travgo_flight_get_option( 'cache_ttl_carriers', 12 * HOUR_IN_SECONDS );
		set_transient( 'tgf_carriers', $response, $ttl );
		return $response;
	}

	public function get_providers() {
		$cached = get_transient( 'tgf_providers' );
		if ( $cached ) {
			return $cached;
		}
		$response = $this->api->get_carrier_providers();
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$ttl = (int) travgo_flight_get_option( 'cache_ttl_providers', 12 * HOUR_IN_SECONDS );
		set_transient( 'tgf_providers', $response, $ttl );
		return $response;
	}
}
