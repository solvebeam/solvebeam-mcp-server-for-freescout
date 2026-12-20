<?php
/**
 * Uninstall
 *
 * Removes the settings and the AI log.
 *
 * @author    SolveBeam
 * @copyright 2026 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\FreeScoutMcpServer
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * WordPress database abstraction object.
 *
 * @var \wpdb $wpdb
 */
global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the custom table of the plugin.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}solvebeam_freescout_ai_log" );

delete_option( 'solvebeam_freescout_url' );
delete_option( 'solvebeam_freescout_api_key' );
delete_option( 'solvebeam_freescout_cf_access_client_id' );
delete_option( 'solvebeam_freescout_cf_access_client_secret' );
delete_option( 'solvebeam_freescout_ai_tag' );
delete_metadata( 'user', 0, 'solvebeam_freescout_email', '', true );
delete_option( 'solvebeam_freescout_ai_log_db_version' );
