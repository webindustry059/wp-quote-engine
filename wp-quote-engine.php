<?php
/**
 * Plugin Name:       WP Quote Engine
 * Plugin URI:        https://github.com/yourusername/wp-quote-engine
 * Description:       A portable, extensible quote-request and pricing engine for WordPress. Demonstrates OOP plugin architecture, custom DB abstraction, REST API, and AJAX patterns.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Muhammad Ayaz
 * Author URI:        https://muhammadayaz.online
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-quote-engine
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ── Constants ──────────────────────────────────────────────────────────────────
define( 'WPQE_VERSION',  '1.0.0' );
define( 'WPQE_FILE',     __FILE__ );
define( 'WPQE_DIR',      plugin_dir_path( __FILE__ ) );
define( 'WPQE_URL',      plugin_dir_url( __FILE__ ) );
define( 'WPQE_BASENAME', plugin_basename( __FILE__ ) );

// ── Autoloader ─────────────────────────────────────────────────────────────────
spl_autoload_register( static function ( string $class ): void {
	$prefix   = 'WPQuoteEngine\\';
	$base_dir = WPQE_DIR . 'includes/';
	$len      = strlen( $prefix );

	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative = substr( $class, $len );
	$file     = $base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative ) . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

// ── Lifecycle hooks ────────────────────────────────────────────────────────────
register_activation_hook( WPQE_FILE,   [ 'WPQuoteEngine\\Install', 'activate' ] );
register_deactivation_hook( WPQE_FILE, [ 'WPQuoteEngine\\Install', 'deactivate' ] );

// ── Bootstrap ──────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', [ 'WPQuoteEngine\\Core', 'instance' ] );
