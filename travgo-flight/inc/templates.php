<?php
/**
 * Template helpers.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load a template and optionally pass variables.
 *
 * @param string $template Template filename.
 * @param array  $vars     Variables to extract to scope.
 */
function travgo_flight_get_template( $template, $vars = array() ) {
	$path = travgo_flight_locate_template( $template );
	if ( ! file_exists( $path ) ) {
		echo esc_html( sprintf( /* translators: %s template name */ __( 'Template not found: %s', 'travgo-flight' ), $template ) );
		return;
	}
	if ( ! empty( $vars ) && is_array( $vars ) ) {
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	}
	include $path;
}
