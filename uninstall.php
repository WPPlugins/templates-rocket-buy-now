<?php
/**
 * Uninstall handler.
 *
 * Runs in isolation when the plugin is deleted from the Plugins screen. Removes
 * the single option the plugin stores, on single-site and across every site of
 * a multisite network. The option name is hard-coded because plugin constants
 * are not loaded during uninstall.
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete plugin options for the current site.
 *
 * @return void
 */
function bnrkt_uninstall_cleanup() {
	delete_option( 'bnrkt_settings' );
}

if ( is_multisite() ) {
	$bnrkt_site_ids = get_sites( array( 'fields' => 'ids' ) );

	foreach ( $bnrkt_site_ids as $bnrkt_site_id ) {
		switch_to_blog( $bnrkt_site_id );
		bnrkt_uninstall_cleanup();
		restore_current_blog();
	}

	unset( $bnrkt_site_ids, $bnrkt_site_id );
} else {
	bnrkt_uninstall_cleanup();
}
