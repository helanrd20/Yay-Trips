<?php
/**
 * Main plugin loader.
 *
 * @package Travgo_Flight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once TRAVGO_FLIGHT_DIR . 'inc/helpers.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/templates.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-settings.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-session.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-api-client.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-cache.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-router.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-search.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-booking.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-reschedule.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-postbooking.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-cancel.php';
require_once TRAVGO_FLIGHT_DIR . 'inc/class-printout.php';

class Travgo_Flight_Loader {
	/**
	 * Singleton instance.
	 *
	 * @var Travgo_Flight_Loader
	 */
	private static $instance;

	/**
	 * Get instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Init hooks.
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_init', array( 'Travgo_Flight_Settings', 'register_settings' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue front-end assets.
	 */
	public function enqueue_assets() {
		wp_register_style( 'travgo-flight-style', TRAVGO_FLIGHT_URL . 'public/css/style.css', array(), TRAVGO_FLIGHT_VERSION );
		wp_register_script( 'travgo-flight-app', TRAVGO_FLIGHT_URL . 'public/js/app.js', array(), TRAVGO_FLIGHT_VERSION, true );

		$rest_info = array(
			'root'       => esc_url_raw( rest_url( 'travgo/v1/' ) ),
			'nonce'      => wp_create_nonce( 'travgo_flight' ),
			'pluginUrl'  => TRAVGO_FLIGHT_URL,
			'assetsUrl'  => TRAVGO_FLIGHT_URL . 'public/',
			'i18n'       => array(
				'searching' => __( 'Searching...', 'travgo-flight' ),
				'loading'   => __( 'Loading...', 'travgo-flight' ),
				'error'     => __( 'Something went wrong.', 'travgo-flight' ),
			),
		);
		wp_localize_script( 'travgo-flight-app', 'TravgoFlight', $rest_info );

		wp_enqueue_style( 'travgo-flight-style' );
		wp_enqueue_script( 'travgo-flight-app' );
	}

	/**
	 * Enqueue admin assets (reuse front scripts for admin page actions).
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'travgo_flight' ) ) {
			return;
		}
		$this->enqueue_assets();
	}

	/**
	 * Register settings page.
	 */
	public function register_settings_page() {
		Travgo_Flight_Settings::register_menu();
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes() {
		$api_client  = new Travgo_Flight_Api_Client();
		$cache       = new Travgo_Flight_Cache( $api_client );
		$search      = new Travgo_Flight_Search( $api_client, $cache );
		$booking     = new Travgo_Flight_Booking( $api_client );
		$reschedule  = new Travgo_Flight_Reschedule( $api_client );
		$postbooking = new Travgo_Flight_Postbooking( $api_client );
		$cancel      = new Travgo_Flight_Cancel( $api_client );
		$printout    = new Travgo_Flight_Printout( $api_client );

		$router = new Travgo_Flight_Router( $api_client, $cache, $search, $booking, $reschedule, $postbooking, $cancel, $printout );
		$router->register_routes();
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes() {
		add_shortcode( 'travgo_flight_search', array( $this, 'shortcode_search' ) );
		add_shortcode( 'travgo_flight_checkout', array( $this, 'shortcode_checkout' ) );
		add_shortcode( 'travgo_flight_manage', array( $this, 'shortcode_manage' ) );
		add_shortcode( 'travgo_flight_printout', array( $this, 'shortcode_printout' ) );
		add_shortcode( 'travgo_flight_debug', array( $this, 'shortcode_debug' ) );
	}

	public function shortcode_search( $atts = array() ) {
		ob_start();
		travgo_flight_get_template( 'search-form.php', array() );
		return ob_get_clean();
	}

	public function shortcode_checkout( $atts = array() ) {
		ob_start();
		travgo_flight_get_template( 'checkout.php', array() );
		return ob_get_clean();
	}

	public function shortcode_manage( $atts = array() ) {
		ob_start();
		travgo_flight_get_template( 'manage-booking.php', array() );
		return ob_get_clean();
	}

	public function shortcode_printout( $atts = array() ) {
		ob_start();
		travgo_flight_get_template( 'printout.php', array() );
		return ob_get_clean();
	}

	public function shortcode_debug( $atts = array() ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		ob_start();
		echo '<div class="tgf-debug">';
		echo '<h3>' . esc_html__( 'Travgo Flight Debug', 'travgo-flight' ) . '</h3>';
		echo '<pre class="tgf-pre" aria-live="polite" id="tgf-debug-output"></pre>';
		echo '<button class="tgf-button" data-tgf-action="balance">' . esc_html__( 'Show Balance', 'travgo-flight' ) . '</button> ';
		echo '<button class="tgf-button" data-tgf-action="signin">' . esc_html__( 'Test Signin', 'travgo-flight' ) . '</button> ';
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Register Gutenberg blocks from metadata.
	 */
	public function register_blocks() {
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( TRAVGO_FLIGHT_DIR . 'blocks/search' );
			register_block_type( TRAVGO_FLIGHT_DIR . 'blocks/manage' );
			register_block_type( TRAVGO_FLIGHT_DIR . 'blocks/checkout' );
		}
	}
}
