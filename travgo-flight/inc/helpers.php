<?php
/**
 * Helper functions.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get plugin option value with default.
 *
 * @param string $key Option key.
 * @param mixed  $default Default value.
 *
 * @return mixed
 */
function travgo_flight_get_option( $key, $default = '' ) {
	$options = get_option( 'travgo_flight_options', array() );
	if ( isset( $options[ $key ] ) && '' !== $options[ $key ] ) {
		return $options[ $key ];
	}
	return $default;
}

/**
 * Sanitize boolean checkbox.
 */
function travgo_flight_sanitize_bool( $val ) {
	return ( isset( $val ) && ( '1' === $val || 1 === $val || true === $val ) ) ? 1 : 0;
}

/**
 * Verify Travgo REST nonce for write operations.
 *
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function travgo_flight_verify_rest_nonce( $request ) {
	$nonce = $request->get_header( 'x-travgo-nonce' );
	if ( ! $nonce ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
	}
	return (bool) wp_verify_nonce( $nonce, 'travgo_flight' );
}

/**
 * Prepare a WP_Error response in WordPress envelope.
 *
 * @param WP_Error $error Error.
 * @return WP_REST_Response
 */
function travgo_flight_error_to_response( $error ) {
	$status = (int) $error->get_error_code();
	if ( $status < 100 ) {
		$status = 400;
	}
	$data = array(
		'error_code' => $status,
		'error_msg'  => $error->get_error_message(),
		'response'   => new stdClass(),
	);
	return new WP_REST_Response( $data, $status );
}

/**
 * Get template path with theme override support.
 *
 * @param string $template Template file name.
 * @return string
 */
function travgo_flight_locate_template( $template ) {
	$theme_path = trailingslashit( get_stylesheet_directory() ) . 'travgo-flight/' . $template;
	if ( file_exists( $theme_path ) ) {
		return $theme_path;
	}
	$plugin_path = TRAVGO_FLIGHT_DIR . 'templates/' . $template;
	return $plugin_path;
}
