<?php
/**
 * WP_List_Table implementation for the quotes admin screen.
 *
 * @package WPQuoteEngine\Admin
 */

namespace WPQuoteEngine\Admin;

use WPQuoteEngine\DB;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class QuotesListTable extends \WP_List_Table {

	public function __construct() {
		parent::__construct( [
			'singular' => 'quote',
			'plural'   => 'quotes',
			'ajax'     => false,
		] );
	}

	public function get_columns(): array {
		return [
			'cb'           => '<input type="checkbox" />',
			'quote_number' => __( 'Quote #', 'wp-quote-engine' ),
			'name'         => __( 'Name', 'wp-quote-engine' ),
			'email'        => __( 'Email', 'wp-quote-engine' ),
			'destination'  => __( 'Destination', 'wp-quote-engine' ),
			'quoted_price' => __( 'Quoted Price', 'wp-quote-engine' ),
			'status'       => __( 'Status', 'wp-quote-engine' ),
			'created_at'   => __( 'Submitted', 'wp-quote-engine' ),
		];
	}

	protected function get_sortable_columns(): array {
		return [
			'quote_number' => [ 'quote_number', false ],
			'status'       => [ 'status', false ],
			'created_at'   => [ 'created_at', true ],
		];
	}

	protected function column_default( $item, $column_name ): string {
		return esc_html( $item[ $column_name ] ?? '—' );
	}

	protected function column_cb( $item ): string {
		return sprintf( '<input type="checkbox" name="quote[]" value="%d" />', absint( $item['id'] ) );
	}

	protected function column_quote_number( $item ): string {
		return sprintf(
			'<strong>%s</strong>',
			esc_html( $item['quote_number'] )
		);
	}

	protected function column_status( $item ): string {
		$status_map = [
			'pending'  => 'status-pending',
			'reviewed' => 'status-reviewed',
			'accepted' => 'status-accepted',
			'rejected' => 'status-rejected',
		];
		$class  = $status_map[ $item['status'] ] ?? '';
		return sprintf(
			'<span class="wpqe-status %s">%s</span>',
			esc_attr( $class ),
			esc_html( ucfirst( $item['status'] ) )
		);
	}

	protected function column_quoted_price( $item ): string {
		if ( empty( $item['quoted_price'] ) ) {
			return '—';
		}
		return esc_html( '$' . number_format( (float) $item['quoted_price'], 2 ) );
	}

	protected function column_email( $item ): string {
		return sprintf(
			'<a href="mailto:%s">%s</a>',
			esc_attr( $item['email'] ),
			esc_html( $item['email'] )
		);
	}

	public function prepare_items(): void {
		$status = sanitize_text_field( $_GET['status'] ?? '' );
		$data   = DB::get_quotes( $status );

		$this->_column_headers = [
			$this->get_columns(),
			[],
			$this->get_sortable_columns(),
		];

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$total        = count( $data );

		$this->set_pagination_args( [
			'total_items' => $total,
			'per_page'    => $per_page,
		] );

		$this->items = array_slice( $data, ( $current_page - 1 ) * $per_page, $per_page );
	}
}
