<?php
/**
 * Templates Rocket Buy Now
 *
 * @package           Buy_Now_Rocket
 * @author            Templates Rocket
 * @copyright         2026 Templates Rocket
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:          Templates Rocket Buy Now for WooCommerce
 * Plugin URI:           https://templatesrocket.com/buy-now-rocket
 * Description:          Adds a Buy Now button to WooCommerce products that skips the cart and sends customers straight to checkout. Less friction, fewer abandoned carts.
 * Version:              1.2.1
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Author:               Templates Rocket
 * Author URI:           https://templatesrocket.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          templates-rocket-buy-now
 * Domain Path:          /languages
 * Requires Plugins:     woocommerce
 * WC requires at least: 7.1
 * WC tested up to:      10.7
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 *  Constants
 *  All plugin-wide constants use the BNRKT_ prefix (unique, >= 4 chars).
 * ---------------------------------------------------------------------- */
define( 'BNRKT_VERSION', '1.2.1' );
define( 'BNRKT_PLUGIN_FILE', __FILE__ );
define( 'BNRKT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BNRKT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BNRKT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'BNRKT_OPTION_KEY', 'bnrkt_settings' );
define( 'BNRKT_MIN_WP', '6.5' );
define( 'BNRKT_MIN_PHP', '7.4' );
define( 'BNRKT_MIN_WC', '7.1' );

/**
 * Whether the Templates Rocket Buy Now Pro add-on is active.
 *
 * Pro ships as a separate add-on plugin that loads after this one, so it cannot
 * redefine an immutable constant in time. Instead it hooks the `bnrkt_is_pro`
 * filter (e.g. add_filter( 'bnrkt_is_pro', '__return_true' )). The free tier
 * uses this helper only to suppress its own upgrade hints when Pro is present.
 *
 * @since 1.0.0
 * @return bool True when the Pro add-on is active.
 */
function bnrkt_is_pro() {
	return (bool) apply_filters( 'bnrkt_is_pro', defined( 'BNRKT_IS_PRO' ) && BNRKT_IS_PRO );
}

/**
 * PSR-style autoloader for the plugin's prefixed classes.
 *
 * Maps a class such as `BNRKT_Settings` to the file `class-bnrkt-settings.php`
 * and searches includes/, admin/ and public/ in that order. File names match
 * the class prefix exactly so the loader can never drift from the class names.
 *
 * @since 1.0.0
 * @param string $class Fully qualified class name requested by PHP.
 * @return void
 */
function bnrkt_autoload( $class ) {
	if ( 0 !== strpos( $class, 'BNRKT_' ) ) {
		return;
	}

	$slug = strtolower( str_replace( '_', '-', substr( $class, 6 ) ) );
	$file = 'class-bnrkt-' . $slug . '.php';

	foreach ( array( 'includes', 'admin', 'public' ) as $dir ) {
		$path = BNRKT_PLUGIN_DIR . $dir . '/' . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
			return;
		}
	}
}
spl_autoload_register( 'bnrkt_autoload' );

/* -------------------------------------------------------------------------
 *  Lifecycle hooks
 *  Uninstall is handled by uninstall.php so it runs in isolation.
 * ---------------------------------------------------------------------- */
register_activation_hook( __FILE__, array( 'BNRKT_Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BNRKT_Core', 'deactivate' ) );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 *
 * Templates Rocket Buy Now never touches order storage directly, so it is fully
 * compatible with custom order tables. Declared on `before_woocommerce_init`
 * as required by WooCommerce's feature compatibility API.
 *
 * @since 1.0.0
 * @return void
 */
function bnrkt_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			BNRKT_PLUGIN_FILE,
			true
		);
	}
}
add_action( 'before_woocommerce_init', 'bnrkt_declare_hpos_compatibility' );

/**
 * Boot the plugin once all plugins are loaded.
 *
 * WooCommerce must be present and loaded. The `Requires Plugins` header already
 * enforces this on WordPress 6.5+, but we keep a defensive runtime check so
 * older installs (or a deactivated WooCommerce) get a graceful admin notice
 * instead of a fatal error.
 *
 * @since 1.0.0
 * @return void
 */
function bnrkt_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'bnrkt_notice_missing_woocommerce' );
		return;
	}

	BNRKT_Core::instance();
}
add_action( 'plugins_loaded', 'bnrkt_init' );

/**
 * Render an admin notice when WooCommerce is not active.
 *
 * @since 1.0.0
 * @return void
 */
function bnrkt_notice_missing_woocommerce() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Templates Rocket Buy Now requires WooCommerce to be installed and active.', 'templates-rocket-buy-now' )
	);
}
