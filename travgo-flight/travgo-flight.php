<?php
/**
 * Plugin Name: Travgo Flight
 * Description: Connects to Orbis/Travgo Airline API to search, book, manage, and print airline tickets.
 * Version: 1.0.0
 * Author: Travgo
 * Text Domain: travgo-flight
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define constants.
if ( ! defined( 'TRAVGO_FLIGHT_VERSION' ) ) {
	define( 'TRAVGO_FLIGHT_VERSION', '1.0.0' );
}
if ( ! defined( 'TRAVGO_FLIGHT_FILE' ) ) {
	define( 'TRAVGO_FLIGHT_FILE', __FILE__ );
}
if ( ! defined( 'TRAVGO_FLIGHT_DIR' ) ) {
	define( 'TRAVGO_FLIGHT_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'TRAVGO_FLIGHT_URL' ) ) {
	define( 'TRAVGO_FLIGHT_URL', plugin_dir_url( __FILE__ ) );
}

// Load text domain.
function travgo_flight_load_textdomain() {
	load_plugin_textdomain( 'travgo-flight', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'travgo_flight_load_textdomain' );

// Bootstrap loader.
require_once TRAVGO_FLIGHT_DIR . 'inc/class-loader.php';

function travgo_flight_run() {
	$loader = Travgo_Flight_Loader::get_instance();
	$loader->init();
}
add_action( 'plugins_loaded', 'travgo_flight_run', 20 );

// Activation/Deactivation hooks.
function travgo_flight_activate() {
	// Nothing persistent to install; reserved for future use.
}

function travgo_flight_deactivate() {
	// Cleanup transient signature on deactivate.
	if ( class_exists( 'Travgo_Flight_Session' ) ) {
		$session = new Travgo_Flight_Session();
		$session->clear_signature();
	}
}

register_activation_hook( __FILE__, 'travgo_flight_activate' );
register_deactivation_hook( __FILE__, 'travgo_flight_deactivate' );
