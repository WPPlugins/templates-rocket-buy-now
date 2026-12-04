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
 * Version:              1.3.1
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


/* ── In-plugin review prompt: after 14 days, on this plugin's own pages, dismissible ── */
add_action( 'admin_init', function () {
	if ( false === get_option( 'bnrkt_installed_at' ) ) { add_option( 'bnrkt_installed_at', time() ); }
	if ( isset( $_GET['bnrkt_review'], $_GET['_wpnonce'] ) && 'dismiss' === $_GET['bnrkt_review']
		&& current_user_can( 'manage_woocommerce' )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bnrkt_review' ) ) {
		update_option( 'bnrkt_review_dismissed', 1 );
		wp_safe_redirect( remove_query_arg( array( 'bnrkt_review', '_wpnonce' ) ) );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'templates-rocket-buy-now' !== $page ) { return; }
	$since = (int) get_option( 'bnrkt_installed_at' );
	if ( ! $since || ( time() - $since ) < 14 * DAY_IN_SECONDS || get_option( 'bnrkt_review_dismissed' ) ) { return; }
	$reviews = 'https://wordpress.org/support/plugin/templates-rocket-buy-now/reviews/#new-post';
	$dismiss = wp_nonce_url( add_query_arg( 'bnrkt_review', 'dismiss' ), 'bnrkt_review' );
	echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Enjoying Templates Rocket Buy Now?', 'templates-rocket-buy-now' ) . '</strong> ' . esc_html__( 'A quick review on WordPress.org really helps us keep building it.', 'templates-rocket-buy-now' ) . ' <a class="button button-primary" style="margin-left:6px" href="' . esc_url( $reviews ) . '" target="_blank" rel="noopener">' . esc_html__( 'Leave a review', 'templates-rocket-buy-now' ) . '</a> <a href="' . esc_url( $dismiss ) . '" style="margin-left:6px">' . esc_html__( 'No thanks', 'templates-rocket-buy-now' ) . '</a></p></div>';
} );
