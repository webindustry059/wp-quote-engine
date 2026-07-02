<?php
/**
 * Admin AJAX handlers.
 *
 * All handlers verify nonce + capability before touching data.
 *
 * @package WPQuoteEngine\Admin
 */

namespace WPQuoteEngine\Admin;

use WPQuoteEngine\DB;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Ajax {

	public function __construct() {
		add_action( 'wp_ajax_wpqe_update_quote_status', [ $this, 'update_quote_status' ] );
		add_action( 'wp_ajax_wpqe_add_service',         [ $this, 'add_service' ] );
		add_action( 'wp_ajax_wpqe_delete_service',      [ $this, 'delete_service' ] );
	}

	public function update_quote_status(): void {
		$this->verify_nonce_and_capability();

		$id     = absint( $_POST['quote_id'] ?? 0 );
		$status = sanitize_text_field( $_POST['status'] ?? '' );
		$price  = isset( $_POST['quoted_price'] ) ? (float) $_POST['quoted_price'] : null;

		if ( ! $id || ! $status ) {
			wp_send_json_error( [ 'message' => __( 'Invalid parameters.', 'wp-quote-engine' ) ] );
		}

		$updated = DB::update_quote_status( $id, $status, $price );

		if ( ! $updated ) {
			wp_send_json_error( [ 'message' => __( 'Failed to update quote status.', 'wp-quote-engine' ) ] );
		}

		wp_send_json_success( [ 'message' => __( 'Quote updated.', 'wp-quote-engine' ) ] );
	}

	public function add_service(): void {
		$this->verify_nonce_and_capability();

		$name        = sanitize_text_field( $_POST['name'] ?? '' );
		$description = sanitize_textarea_field( $_POST['description'] ?? '' );

		if ( empty( $name ) ) {
			wp_send_json_error( [ 'message' => __( 'Service name is required.', 'wp-quote-engine' ) ] );
		}

		$id = DB::insert_service( $name, $description );

		if ( false === $id ) {
			wp_send_json_error( [ 'message' => __( 'Failed to add service.', 'wp-quote-engine' ) ] );
		}

		wp_send_json_success( [ 'id' => $id, 'name' => $name ] );
	}

	public function delete_service(): void {
		$this->verify_nonce_and_capability();

		$id = absint( $_POST['service_id'] ?? 0 );
		if ( ! $id ) {
			wp_send_json_error( [ 'message' => __( 'Invalid service ID.', 'wp-quote-engine' ) ] );
		}

		$deleted = DB::delete_service( $id );

		if ( ! $deleted ) {
			wp_send_json_error( [ 'message' => __( 'Failed to delete service.', 'wp-quote-engine' ) ] );
		}

		wp_send_json_success( [ 'message' => __( 'Service deleted.', 'wp-quote-engine' ) ] );
	}

	// ── Internal ─────────────────────────────────────────────────────────

	private function verify_nonce_and_capability(): void {
		if ( ! check_ajax_referer( 'wpqe_admin_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'wp-quote-engine' ) ], 403 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'wp-quote-engine' ) ], 403 );
		}
	}
}
