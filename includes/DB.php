<?php
/**
 * Database abstraction layer.
 *
 * All direct $wpdb calls live here. No other class in the plugin
 * touches SQL directly — this is the single point of truth for
 * all database reads and writes.
 *
 * @package WPQuoteEngine
 */

namespace WPQuoteEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DB {

	// ── Services ──────────────────────────────────────────────────────────

	public static function get_services( string $status = 'active' ): array {
		global $wpdb;
		$table = Install::services_table();
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = %s ORDER BY name ASC",
				$status
			),
			ARRAY_A
		) ?: [];
	}

	public static function get_service( int $id ): ?array {
		global $wpdb;
		$table = Install::services_table();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);
		return $row ?: null;
	}

	public static function insert_service( string $name, string $description = '' ): int|false {
		global $wpdb;
		$result = $wpdb->insert(
			Install::services_table(),
			[
				'name'        => sanitize_text_field( $name ),
				'description' => sanitize_textarea_field( $description ),
				'status'      => 'active',
			],
			[ '%s', '%s', '%s' ]
		);
		return $result ? (int) $wpdb->insert_id : false;
	}

	public static function update_service( int $id, array $data ): bool {
		global $wpdb;
		$allowed = [ 'name', 'description', 'status' ];
		$clean   = array_intersect_key( $data, array_flip( $allowed ) );
		if ( empty( $clean ) ) {
			return false;
		}
		return (bool) $wpdb->update(
			Install::services_table(),
			$clean,
			[ 'id' => $id ],
			array_fill( 0, count( $clean ), '%s' ),
			[ '%d' ]
		);
	}

	public static function delete_service( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete(
			Install::services_table(),
			[ 'id' => $id ],
			[ '%d' ]
		);
	}

	// ── Rates ─────────────────────────────────────────────────────────────

	public static function get_rates( ?int $service_id = null ): array {
		global $wpdb;
		$table = Install::rates_table();

		if ( null !== $service_id ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT r.*, s.name as service_name
					 FROM {$table} r
					 JOIN " . Install::services_table() . " s ON s.id = r.service_id
					 WHERE r.service_id = %d
					 ORDER BY r.destination ASC",
					$service_id
				),
				ARRAY_A
			) ?: [];
		}

		return $wpdb->get_results(
			"SELECT r.*, s.name as service_name
			 FROM {$table} r
			 JOIN " . Install::services_table() . " s ON s.id = r.service_id
			 ORDER BY s.name ASC, r.destination ASC",
			ARRAY_A
		) ?: [];
	}

	public static function get_rate_for_service_destination( int $service_id, string $destination ): ?array {
		global $wpdb;
		$table = Install::rates_table();
		$today = current_time( 'Y-m-d' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table}
				 WHERE service_id  = %d
				   AND destination = %s
				   AND (valid_from  IS NULL OR valid_from  <= %s)
				   AND (valid_until IS NULL OR valid_until >= %s)
				 ORDER BY valid_from DESC
				 LIMIT 1",
				$service_id,
				$destination,
				$today,
				$today
			),
			ARRAY_A
		);
		return $row ?: null;
	}

	public static function insert_rate( array $data ): int|false {
		global $wpdb;
		$result = $wpdb->insert(
			Install::rates_table(),
			[
				'service_id'  => absint( $data['service_id'] ),
				'destination' => sanitize_text_field( $data['destination'] ),
				'base_price'  => (float) $data['base_price'],
				'currency'    => strtoupper( sanitize_text_field( $data['currency'] ?? 'USD' ) ),
				'valid_from'  => sanitize_text_field( $data['valid_from'] ?? '' ) ?: null,
				'valid_until' => sanitize_text_field( $data['valid_until'] ?? '' ) ?: null,
			],
			[ '%d', '%s', '%f', '%s', '%s', '%s' ]
		);
		return $result ? (int) $wpdb->insert_id : false;
	}

	// ── Quotes ────────────────────────────────────────────────────────────

	public static function get_quotes( string $status = '' ): array {
		global $wpdb;
		$table = Install::quotes_table();

		if ( $status ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC",
					$status
				),
				ARRAY_A
			) ?: [];
		}

		return $wpdb->get_results(
			"SELECT * FROM {$table} ORDER BY created_at DESC",
			ARRAY_A
		) ?: [];
	}

	public static function get_quote_by_token( string $token ): ?array {
		global $wpdb;
		$table = Install::quotes_table();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE token = %s LIMIT 1",
				sanitize_text_field( $token )
			),
			ARRAY_A
		);
		return $row ?: null;
	}

	public static function get_quote( int $id ): ?array {
		global $wpdb;
		$table = Install::quotes_table();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);
		return $row ?: null;
	}

	public static function insert_quote( array $data ): int|false {
		global $wpdb;

		$quote_number = self::generate_quote_number();
		$token        = bin2hex( random_bytes( 32 ) ); // 64-char hex token

		$result = $wpdb->insert(
			Install::quotes_table(),
			[
				'quote_number' => $quote_number,
				'token'        => $token,
				'service_id'   => ! empty( $data['service_id'] ) ? absint( $data['service_id'] ) : null,
				'destination'  => sanitize_text_field( $data['destination'] ?? '' ),
				'name'         => sanitize_text_field( $data['name'] ),
				'email'        => sanitize_email( $data['email'] ),
				'details'      => sanitize_textarea_field( $data['details'] ?? '' ),
				'status'       => 'pending',
				'expires_at'   => gmdate( 'Y-m-d H:i:s', strtotime( '+30 days' ) ),
			],
			[ '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);

		return $result ? (int) $wpdb->insert_id : false;
	}

	public static function update_quote_status( int $id, string $status, ?float $quoted_price = null ): bool {
		global $wpdb;
		$allowed_statuses = [ 'pending', 'reviewed', 'accepted', 'rejected' ];
		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			return false;
		}

		$data   = [ 'status' => $status ];
		$format = [ '%s' ];

		if ( null !== $quoted_price ) {
			$data['quoted_price'] = $quoted_price;
			$format[]             = '%f';
		}

		return (bool) $wpdb->update(
			Install::quotes_table(),
			$data,
			[ 'id' => $id ],
			$format,
			[ '%d' ]
		);
	}

	// ── Helpers ───────────────────────────────────────────────────────────

	private static function generate_quote_number(): string {
		return 'QE-' . strtoupper( substr( uniqid( '', true ), -8 ) );
	}

	/**
	 * Cached destination list for dropdown population.
	 * Transient-backed to avoid repeated DB hits on form loads.
	 */
	public static function get_destinations_cached(): array {
		$cache_key = 'wpqe_destinations';
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		global $wpdb;
		$table = Install::rates_table();
		$rows  = $wpdb->get_col(
			"SELECT DISTINCT destination FROM {$table} ORDER BY destination ASC"
		) ?: [];

		set_transient( $cache_key, $rows, HOUR_IN_SECONDS );
		return $rows;
	}

	/**
	 * Bust the destinations transient whenever rates change.
	 */
	public static function bust_destinations_cache(): void {
		delete_transient( 'wpqe_destinations' );
	}
}
