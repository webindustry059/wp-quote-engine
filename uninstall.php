<?php
/**
 * Uninstall script — runs when the plugin is deleted via WP admin.
 *
 * Removes all plugin data: custom tables and options.
 * Does NOT run on deactivation — only on deletion.
 *
 * @package WPQuoteEngine
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$tables = [
	$wpdb->prefix . 'wpqe_quotes',
	$wpdb->prefix . 'wpqe_rates',
	$wpdb->prefix . 'wpqe_services',
];

// Drop in dependency order (quotes/rates reference services).
foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

delete_option( 'wpqe_db_version' );
delete_transient( 'wpqe_destinations' );
