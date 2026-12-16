<?php
/**
 * Clean-up on uninstall: removes all options stored by the plugin.
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mvp_index' );
delete_option( 'mvp_refs' );
delete_option( 'mvp_state' );
delete_option( 'mvp_queue' );
delete_option( 'mvp_version' );
delete_option( 'mvp_logstats' );
delete_option( 'mvp_settings' );
delete_transient( 'mvp_qsize' );
delete_transient( 'mvp_blocked' );
delete_option( 'mvp_auto_progress' );
delete_option( 'mvp_auto_last' );
delete_transient( 'mvp_auto_lock' );
wp_clear_scheduled_hook( 'mvp_auto_run' );
wp_clear_scheduled_hook( 'mvp_auto_step' );
