<?php
/**
 * Frontend quote request form.
 *
 * Usage: [wpqe_quote_form] on any page or post.
 *
 * @package WPQuoteEngine\Frontend
 */

namespace WPQuoteEngine\Frontend;

use WPQuoteEngine\DB;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QuoteForm {

	public function __construct() {
		add_shortcode( 'wpqe_quote_form',     [ $this, 'render_shortcode' ] );
		add_action( 'wp_enqueue_scripts',     [ $this, 'enqueue_assets' ] );
		add_action( 'wp_ajax_wpqe_submit_quote',        [ $this, 'handle_submission' ] );
		add_action( 'wp_ajax_nopriv_wpqe_submit_quote', [ $this, 'handle_submission' ] );
	}

	public function enqueue_assets(): void {
		// Only load when the shortcode is present on the current page.
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'wpqe_quote_form' ) ) {
			return;
		}

		wp_enqueue_script(
			'wpqe-quote-form',
			WPQE_URL . 'assets/js/quote-form.js',
			[],
			WPQE_VERSION,
			true
		);

		wp_localize_script( 'wpqe-quote-form', 'wpqeForm', [
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'wpqe_quote_form_nonce' ),
			'restUrl'  => esc_url_raw( rest_url( 'wpqe/v1' ) ),
			'restNonce'=> wp_create_nonce( 'wp_rest' ),
			'i18n'     => [
				'submitting' => __( 'Submitting…', 'wp-quote-engine' ),
				'success'    => __( 'Your quote request has been submitted. Quote #: ', 'wp-quote-engine' ),
				'error'      => __( 'Something went wrong. Please try again.', 'wp-quote-engine' ),
			],
		] );
	}

	public function render_shortcode( array $atts ): string {
		$services     = DB::get_services( 'active' );
		$destinations = DB::get_destinations_cached();

		ob_start();
		?>
		<div class="wpqe-quote-form-wrap" id="wpqe-quote-form-wrap">
			<form id="wpqe-quote-form" novalidate>

				<div class="wpqe-field">
					<label for="wpqe-name"><?php esc_html_e( 'Your Name', 'wp-quote-engine' ); ?> <span aria-hidden="true">*</span></label>
					<input type="text" id="wpqe-name" name="name" required autocomplete="name" />
				</div>

				<div class="wpqe-field">
					<label for="wpqe-email"><?php esc_html_e( 'Email Address', 'wp-quote-engine' ); ?> <span aria-hidden="true">*</span></label>
					<input type="email" id="wpqe-email" name="email" required autocomplete="email" />
				</div>

				<?php if ( ! empty( $services ) ) : ?>
				<div class="wpqe-field">
					<label for="wpqe-service"><?php esc_html_e( 'Service Type', 'wp-quote-engine' ); ?></label>
					<select id="wpqe-service" name="service_id">
						<option value=""><?php esc_html_e( '— Select a service —', 'wp-quote-engine' ); ?></option>
						<?php foreach ( $services as $service ) : ?>
							<option value="<?php echo absint( $service['id'] ); ?>">
								<?php echo esc_html( $service['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php endif; ?>

				<?php if ( ! empty( $destinations ) ) : ?>
				<div class="wpqe-field">
					<label for="wpqe-destination"><?php esc_html_e( 'Destination', 'wp-quote-engine' ); ?></label>
					<select id="wpqe-destination" name="destination">
						<option value=""><?php esc_html_e( '— Select a destination —', 'wp-quote-engine' ); ?></option>
						<?php foreach ( $destinations as $destination ) : ?>
							<option value="<?php echo esc_attr( $destination ); ?>">
								<?php echo esc_html( $destination ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php endif; ?>

				<div id="wpqe-rate-preview" class="wpqe-rate-preview" aria-live="polite" hidden></div>

				<div class="wpqe-field">
					<label for="wpqe-details"><?php esc_html_e( 'Additional Details', 'wp-quote-engine' ); ?></label>
					<textarea id="wpqe-details" name="details" rows="4"></textarea>
				</div>

				<div class="wpqe-field">
					<button type="submit" class="wpqe-submit-btn">
						<?php esc_html_e( 'Request Quote', 'wp-quote-engine' ); ?>
					</button>
				</div>

				<div id="wpqe-form-message" class="wpqe-form-message" aria-live="assertive" role="status"></div>

			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	public function handle_submission(): void {
		if ( ! check_ajax_referer( 'wpqe_quote_form_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'wp-quote-engine' ) ], 403 );
		}

		$name  = sanitize_text_field( $_POST['name'] ?? '' );
		$email = sanitize_email( $_POST['email'] ?? '' );

		if ( empty( $name ) ) {
			wp_send_json_error( [ 'message' => __( 'Name is required.', 'wp-quote-engine' ) ] );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json_error( [ 'message' => __( 'A valid email address is required.', 'wp-quote-engine' ) ] );
		}

		$id = DB::insert_quote( [
			'name'        => $name,
			'email'       => $email,
			'service_id'  => absint( $_POST['service_id'] ?? 0 ) ?: null,
			'destination' => sanitize_text_field( $_POST['destination'] ?? '' ),
			'details'     => sanitize_textarea_field( $_POST['details'] ?? '' ),
		] );

		if ( false === $id ) {
			wp_send_json_error( [ 'message' => __( 'Failed to submit your request. Please try again.', 'wp-quote-engine' ) ] );
		}

		$quote = DB::get_quote( $id );
		wp_send_json_success( [
			'quote_number' => $quote['quote_number'],
			'message'      => sprintf(
				/* translators: %s: Quote number */
				__( 'Request submitted. Your quote reference is %s.', 'wp-quote-engine' ),
				$quote['quote_number']
			),
		] );
	}
}
