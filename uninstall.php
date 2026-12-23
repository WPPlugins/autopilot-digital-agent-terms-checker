<?php
/**
 * Removes everything the plugin saved: one option per site.
 *
 * @package AgentTermsCheckerForWooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $atcw_site_id ) {
		switch_to_blog( $atcw_site_id );
		delete_option( 'atcw_agent_terms_page_id' );
		restore_current_blog();
	}
} else {
	delete_option( 'atcw_agent_terms_page_id' );
}
