<?php
/**
 * Registers the admin menu and enqueues admin assets.
 *
 * @package WPQuoteEngine\Admin
 */

namespace WPQuoteEngine\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Menu {

	public function __construct() {
		add_action( 'admin_menu',            [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function register_menu(): void {
		add_menu_page(
			__( 'Quote Engine', 'wp-quote-engine' ),
			__( 'Quote Engine', 'wp-quote-engine' ),
			'manage_options',
			'wpqe-quotes',
			[ $this, 'render_quotes_page' ],
			'dashicons-clipboard',
			30
		);

		add_submenu_page(
			'wpqe-quotes',
			__( 'All Quotes', 'wp-quote-engine' ),
			__( 'All Quotes', 'wp-quote-engine' ),
			'manage_options',
			'wpqe-quotes',
			[ $this, 'render_quotes_page' ]
		);

		add_submenu_page(
			'wpqe-quotes',
			__( 'Services', 'wp-quote-engine' ),
			__( 'Services', 'wp-quote-engine' ),
			'manage_options',
			'wpqe-services',
			[ $this, 'render_services_page' ]
		);

		add_submenu_page(
			'wpqe-quotes',
			__( 'Rates', 'wp-quote-engine' ),
			__( 'Rates', 'wp-quote-engine' ),
			'manage_options',
			'wpqe-rates',
			[ $this, 'render_rates_page' ]
		);
	}

	public function enqueue_assets( string $hook ): void {
		// Only load on our own admin pages.
		$our_pages = [ 'toplevel_page_wpqe-quotes', 'quote-engine_page_wpqe-services', 'quote-engine_page_wpqe-rates' ];
		if ( ! in_array( $hook, $our_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'wpqe-admin',
			WPQE_URL . 'assets/css/admin.css',
			[],
			WPQE_VERSION
		);

		wp_enqueue_script(
			'wpqe-admin',
			WPQE_URL . 'assets/js/admin.js',
			[ 'jquery' ],
			WPQE_VERSION,
			true
		);

		wp_localize_script( 'wpqe-admin', 'wpqeAdmin', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wpqe_admin_nonce' ),
		] );
	}

	public function render_quotes_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-quote-engine' ) );
		}
		$table = new QuotesListTable();
		$table->prepare_items();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Quote Requests', 'wp-quote-engine' ); ?></h1>
			<form method="post">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	public function render_services_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-quote-engine' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Services', 'wp-quote-engine' ); ?></h1>
			<p><?php esc_html_e( 'Manage available service types.', 'wp-quote-engine' ); ?></p>
			<div id="wpqe-services-app">
				<form id="wpqe-add-service-form">
					<input type="text" name="name" placeholder="<?php esc_attr_e( 'Service name', 'wp-quote-engine' ); ?>" required />
					<textarea name="description" placeholder="<?php esc_attr_e( 'Description (optional)', 'wp-quote-engine' ); ?>"></textarea>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Service', 'wp-quote-engine' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	public function render_rates_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-quote-engine' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Rates', 'wp-quote-engine' ); ?></h1>
			<p><?php esc_html_e( 'Manage pricing rates per service and destination.', 'wp-quote-engine' ); ?></p>
		</div>
		<?php
	}
}
