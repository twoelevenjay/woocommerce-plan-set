<?php
/**
 * Clean removal of Plan Set plugin data.
 *
 * @package PlanSet
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Remove options.
delete_option( 'ps_version' );
delete_option( 'ps_import_mode' );
delete_option( 'ps_batch_size' );
delete_option( 'ps_enable_logging' );

// Remove transients.
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ps_%' OR option_name LIKE '_transient_timeout_ps_%'" );

// Remove scheduled events.
wp_clear_scheduled_hook( 'ps_batch_import' );
