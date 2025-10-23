<?php
/**
 * Session/signature management.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Travgo_Flight_Session {
	const TRANSIENT_KEY = 'travgo_flight_signature';

	/**
	 * Get current signature from transient.
	 *
	 * @return array{signature:string|null,expires_at:int|null,valid:bool}
	 */
	public function get_signature_state() {
		$data = get_transient( self::TRANSIENT_KEY );
		if ( ! is_array( $data ) ) {
			return array(
				'signature'  => null,
				'expires_at' => null,
				'valid'      => false,
			);
		}
		$expires_at = isset( $data['expires_at'] ) ? (int) $data['expires_at'] : 0;
		$valid      = ! empty( $data['signature'] ) && ( time() + 120 ) < $expires_at; // valid if > 2 minutes left.
		return array(
			'signature'  => isset( $data['signature'] ) ? $data['signature'] : null,
			'expires_at' => $expires_at,
			'valid'      => $valid,
		);
	}

	/**
	 * Set signature in transient (18 minutes by default).
	 *
	 * @param string $signature Signature token.
	 * @param int    $ttl       Seconds to live (default 18 minutes).
	 */
	public function set_signature( $signature, $ttl = 1080 ) {
		$data = array(
			'signature'  => $signature,
			'expires_at' => time() + (int) $ttl,
		);
		set_transient( self::TRANSIENT_KEY, $data, (int) $ttl );
	}

	/**
	 * Clear signature.
	 */
	public function clear_signature() {
		delete_transient( self::TRANSIENT_KEY );
	}
}
