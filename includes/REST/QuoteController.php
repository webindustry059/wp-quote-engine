<?php
/**
 * REST API controller for quote requests.
 *
 * Endpoints:
 *   GET    /wp-json/wpqe/v1/services              — list active services
 *   GET    /wp-json/wpqe/v1/destinations          — list available destinations
 *   GET    /wp-json/wpqe/v1/rate                  — get price for service+destination
 *   POST   /wp-json/wpqe/v1/quotes                — submit a quote request
 *   GET    /wp-json/wpqe/v1/quotes/{token}        — retrieve quote by shareable token
 *
 * @package WPQuoteEngine\REST
 */

namespace WPQuoteEngine\REST;

use WPQuoteEngine\DB;
use WP_REST_Controller;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QuoteController extends WP_REST_Controller {

	protected $namespace = 'wpqe/v1';

	public function register_routes(): void {

		register_rest_route( $this->namespace, '/services', [
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_services' ],
				'permission_callback' => '__return_true',
			],
		] );

		register_rest_route( $this->namespace, '/destinations', [
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_destinations' ],
				'permission_callback' => '__return_true',
			],
		] );

		register_rest_route( $this->namespace, '/rate', [
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_rate' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'service_id'  => [
						'required'          => true,
						'validate_callback' => static fn( $v ) => is_numeric( $v ) && $v > 0,
						'sanitize_callback' => 'absint',
					],
					'destination' => [
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					],
				],
			],
		] );

		register_rest_route( $this->namespace, '/quotes', [
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'create_quote' ],
				'permission_callback' => '__return_true',
				'args'                => $this->get_quote_schema_args(),
			],
		] );

		register_rest_route( $this->namespace, '/quotes/(?P<token>[a-f0-9]{64})', [
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_quote' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'token' => [
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					],
				],
			],
		] );
	}

	// ── Handlers ─────────────────────────────────────────────────────────

	public function get_services( WP_REST_Request $request ): WP_REST_Response {
		$services = DB::get_services( 'active' );
		return rest_ensure_response( $services );
	}

	public function get_destinations( WP_REST_Request $request ): WP_REST_Response {
		$destinations = DB::get_destinations_cached();
		return rest_ensure_response( $destinations );
	}

	public function get_rate( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$rate = DB::get_rate_for_service_destination(
			$request->get_param( 'service_id' ),
			$request->get_param( 'destination' )
		);

		if ( null === $rate ) {
			return new WP_Error(
				'wpqe_rate_not_found',
				__( 'No rate found for the selected service and destination.', 'wp-quote-engine' ),
				[ 'status' => 404 ]
			);
		}

		return rest_ensure_response( $rate );
	}

	public function create_quote( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id = DB::insert_quote( [
			'service_id'  => $request->get_param( 'service_id' ),
			'destination' => $request->get_param( 'destination' ),
			'name'        => $request->get_param( 'name' ),
			'email'       => $request->get_param( 'email' ),
			'details'     => $request->get_param( 'details' ),
		] );

		if ( false === $id ) {
			return new WP_Error(
				'wpqe_insert_failed',
				__( 'Failed to save quote request. Please try again.', 'wp-quote-engine' ),
				[ 'status' => 500 ]
			);
		}

		$quote = DB::get_quote( $id );

		return new WP_REST_Response( $quote, 201 );
	}

	public function get_quote( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$quote = DB::get_quote_by_token( $request->get_param( 'token' ) );

		if ( null === $quote ) {
			return new WP_Error(
				'wpqe_quote_not_found',
				__( 'Quote not found or has expired.', 'wp-quote-engine' ),
				[ 'status' => 404 ]
			);
		}

		// Strip internal fields before returning to public.
		unset( $quote['token'] );

		return rest_ensure_response( $quote );
	}

	// ── Schema ────────────────────────────────────────────────────────────

	private function get_quote_schema_args(): array {
		return [
			'name'        => [
				'required'          => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => static fn( $v ) => ! empty( trim( $v ) ),
			],
			'email'       => [
				'required'          => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_email',
				'validate_callback' => 'is_email',
			],
			'service_id'  => [
				'required'          => false,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			],
			'destination' => [
				'required'          => false,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'details'     => [
				'required'          => false,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
			],
		];
	}
}
