<?php
/**
 * Core orchestrator.
 *
 * Wires the object graph together and owns the activation/deactivation
 * lifecycle. It holds no feature logic of its own — it only decides what to
 * load for the current request.
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class BNRKT_Core.
 *
 * @since 1.0.0
 */
final class BNRKT_Core {

	/**
	 * Singleton instance.
	 *
	 * @since 1.0.0
	 * @var BNRKT_Core|null
	 */
	private static $instance = null;

	/**
	 * Retrieve the single shared instance, creating it on first use.
	 *
	 * @since 1.0.0
	 * @return BNRKT_Core
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Wire up the request-appropriate components.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		if ( is_admin() ) {
			new BNRKT_Admin();
		} else {
			// The cart engine and the button renderer only matter on the front,
			// including the form POST that WooCommerce processes on `wp_loaded`.
			new BNRKT_Cart();
			new BNRKT_Public();
		}

		/**
		 * Fires once the plugin has loaded its components.
		 *
		 * The earliest stable hook for the Pro add-on to attach to.
		 *
		 * @since 1.0.0
		 * @param BNRKT_Core $core The core instance.
		 */
		do_action( 'bnrkt_loaded', $this );
	}

	/**
	 * Prevent cloning of the singleton.
	 *
	 * @since 1.0.0
	 */
	private function __clone() {}

	/**
	 * Prevent unserialising of the singleton.
	 *
	 * @since 1.0.0
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing is not allowed.', 'templates-rocket-buy-now' ), '1.0.0' );
	}

	/**
	 * Activation callback: seed default options without overwriting existing ones.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( BNRKT_OPTION_KEY, false ) ) {
			add_option( BNRKT_OPTION_KEY, BNRKT_Settings::get_defaults() );
		}

		/**
		 * Fires on plugin activation, after defaults are seeded.
		 *
		 * @since 1.0.0
		 */
		do_action( 'bnrkt_activate' );
	}

	/**
	 * Deactivation callback.
	 *
	 * The free plugin schedules no cron events and creates no transient data,
	 * so there is nothing persistent to tear down. The action is exposed for
	 * add-ons that do need to clean up on deactivation.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function deactivate() {
		/**
		 * Fires on plugin deactivation.
		 *
		 * @since 1.0.0
		 */
		do_action( 'bnrkt_deactivate' );
	}
}
