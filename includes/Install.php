<?php
/**
 * Handles plugin activation, deactivation, and DB schema management.
 *
 * Three relational tables:
 *   {prefix}wpqe_services    — available service types (e.g. "Standard", "Express")
 *   {prefix}wpqe_rates       — pricing rates per service + destination
 *   {prefix}wpqe_quotes      — submitted quote requests with shareable tokens
 *
 * @package WPQuoteEngine
 */

namespace WPQuoteEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Install {

	const DB_VERSION     = '1.0.0';
	const DB_VERSION_KEY = 'wpqe_db_version';

	// ── Table name helpers ────────────────────────────────────────────────

	public static function services_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'wpqe_services';
	}

	public static function rates_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'wpqe_rates';
	}

	public static function quotes_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'wpqe_quotes';
	}

	// ── Lifecycle ─────────────────────────────────────────────────────────

	public static function activate(): void {
		self::run_migrations();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	// ── Schema ────────────────────────────────────────────────────────────

	public static function run_migrations(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$services = self::services_table();
		$rates    = self::rates_table();
		$quotes   = self::quotes_table();

		// Services — lookup table for available service types.
		dbDelta( "CREATE TABLE {$services} (
			id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name        VARCHAR(100)    NOT NULL,
			description TEXT                     DEFAULT NULL,
			status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
			created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY status (status)
		) {$charset};" );

		// Rates — pricing per service + destination pair.
		// FK to services enforces referential integrity.
		dbDelta( "CREATE TABLE {$rates} (
			id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			service_id     BIGINT UNSIGNED NOT NULL,
			destination    VARCHAR(150)    NOT NULL,
			base_price     DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
			currency       CHAR(3)         NOT NULL DEFAULT 'USD',
			valid_from     DATE                     DEFAULT NULL,
			valid_until    DATE                     DEFAULT NULL,
			created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY service_id (service_id),
			KEY destination (destination(100)),
			CONSTRAINT fk_wpqe_rate_service
				FOREIGN KEY (service_id)
				REFERENCES {$services}(id)
				ON DELETE CASCADE
		) {$charset};" );

		// Quotes — customer-submitted quote requests.
		// token allows shareable/permalink access without exposing the integer ID.
		dbDelta( "CREATE TABLE {$quotes} (
			id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			quote_number VARCHAR(20)     NOT NULL,
			token        CHAR(64)        NOT NULL,
			service_id   BIGINT UNSIGNED          DEFAULT NULL,
			destination  VARCHAR(150)             DEFAULT NULL,
			name         VARCHAR(150)    NOT NULL,
			email        VARCHAR(150)    NOT NULL,
			details      TEXT                     DEFAULT NULL,
			status       ENUM('pending','reviewed','accepted','rejected')
			                            NOT NULL DEFAULT 'pending',
			quoted_price DECIMAL(10,2)            DEFAULT NULL,
			expires_at   DATETIME                 DEFAULT NULL,
			created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY   quote_number (quote_number),
			UNIQUE KEY   token (token),
			KEY          expires_at (expires_at),
			KEY          status (status)
		) {$charset};" );

		update_option( self::DB_VERSION_KEY, self::DB_VERSION );
	}
}
