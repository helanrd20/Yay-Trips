<?php
/**
 * REST API Router.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Router {
	protected $api;
	protected $cache;
	protected $search;
	protected $booking;
	protected $reschedule;
	protected $postbooking;
	protected $cancel;
	protected $printout;

	public function __construct( $api, $cache, $search, $booking, $reschedule, $postbooking, $cancel, $printout ) {
		$this->api         = $api;
		$this->cache       = $cache;
		$this->search      = $search;
		$this->booking     = $booking;
		$this->reschedule  = $reschedule;
		$this->postbooking = $postbooking;
		$this->cancel      = $cancel;
		$this->printout    = $printout;
	}

	public function register_routes() {
		$namespace = 'travgo/v1';

		register_rest_route( $namespace, '/signin', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'route_signin' ),
			'permission_callback' => function( $request ) {
				return current_user_can( 'manage_options' ) && travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/search', array(
			'methods'             => 'POST',
			'callback'            => array( $this->search, 'handle_search' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/price', array(
			'methods'             => 'POST',
			'callback'            => array( $this->search, 'handle_price' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/sell', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_sell' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/contacts', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_contacts' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/passengers', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_passengers' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/ssr', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_ssr' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/seat', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_seat' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/commit', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_commit' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/issue', array(
			'methods'             => 'POST',
			'callback'            => array( $this->booking, 'handle_issue' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/booking', array(
			'methods'             => 'GET',
			'callback'            => array( $this->booking, 'handle_get_booking' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/reschedule/search', array(
			'methods'             => 'POST',
			'callback'            => array( $this->reschedule, 'handle_search' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/reschedule/confirm', array(
			'methods'             => 'POST',
			'callback'            => array( $this->reschedule, 'handle_confirm' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/post/ssr', array(
			'methods'             => 'POST',
			'callback'            => array( $this->postbooking, 'handle_ssr' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/post/seat', array(
			'methods'             => 'POST',
			'callback'            => array( $this->postbooking, 'handle_seat' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/cancel/void', array(
			'methods'             => 'POST',
			'callback'            => array( $this->cancel, 'handle_void' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/cancel/refund', array(
			'methods'             => 'POST',
			'callback'            => array( $this->cancel, 'handle_refund' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/printout', array(
			'methods'             => 'GET',
			'callback'            => array( $this->printout, 'handle_printout' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/balance', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'route_balance' ),
			'permission_callback' => function( $request ) {
				return current_user_can( 'manage_options' ) && travgo_flight_verify_rest_nonce( $request );
			},
		) );

		register_rest_route( $namespace, '/init', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'route_init' ),
			'permission_callback' => function( $request ) {
				return travgo_flight_verify_rest_nonce( $request );
			},
		) );
	}

	public function route_signin( WP_REST_Request $request ) {
		$resp = $this->api->signin();
		if ( is_wp_error( $resp ) ) {
			return travgo_flight_error_to_response( $resp );
		}
		return new WP_REST_Response( $resp, 200 );
	}

	public function route_balance( WP_REST_Request $request ) {
		$resp = $this->api->get_balance();
		if ( is_wp_error( $resp ) ) {
			return travgo_flight_error_to_response( $resp );
		}
		return new WP_REST_Response( $resp, 200 );
	}

	public function route_init( WP_REST_Request $request ) {
		$dest = $this->cache->get_destinations();
		$car  = $this->cache->get_carriers();
		$prov = $this->cache->get_providers();
		if ( is_wp_error( $dest ) ) {
			return travgo_flight_error_to_response( $dest );
		}
		if ( is_wp_error( $car ) ) {
			return travgo_flight_error_to_response( $car );
		}
		if ( is_wp_error( $prov ) ) {
			return travgo_flight_error_to_response( $prov );
		}
		$data = array(
			'error_code' => 0,
			'error_msg'  => '',
			'response'   => array(
				'destinations' => $dest['response'],
				'carriers'     => $car['response'],
				'providers'    => $prov['response'],
			),
		);
		return new WP_REST_Response( $data, 200 );
	}
}
