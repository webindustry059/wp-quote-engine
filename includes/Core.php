<?php
/**
 * Core bootstrap — singleton that wires every service.
 *
 * To add a new feature: instantiate its class inside init().
 * Nothing outside this class should wire hooks directly.
 *
 * @package WPQuoteEngine
 */

namespace WPQuoteEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Core {

	private static ?Core $instance = null;

	private function __construct() {}

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	private function init(): void {

		// Run DB migrations whenever the schema version changes.
		if ( get_option( Install::DB_VERSION_KEY ) !== Install::DB_VERSION ) {
			Install::run_migrations();
		}

		// Translations.
		load_plugin_textdomain(
			'wp-quote-engine',
			false,
			dirname( WPQE_BASENAME ) . '/languages'
		);

		// REST API — registered on both front and admin so endpoints
		// are always available regardless of context.
		add_action( 'rest_api_init', static function (): void {
			( new REST\QuoteController() )->register_routes();
		} );

		// Frontend quote form.
		new Frontend\QuoteForm();

		// Admin area only.
		if ( is_admin() ) {
			new Admin\Menu();
			new Admin\Ajax();
		}
	}
}
