<?php

namespace SendEmails\Admin\ListTables;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// WP_List_Table is not loaded automatically, so we need to load it in our application.
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class ContactsTable.
 *
 * @since 1.0.0
 * @package SendEmails\Admin\ListTables
 */
class ContactsTable extends \WP_List_Table {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'contact',
				'plural'   => 'contacts',
				'ajax'     => false,
				'screen'   => get_current_screen(),
			)
		);
	}

	/**
	 * Prepare items.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function prepare_items() {
		$columns               = $this->get_columns();
		$hidden                = $this->get_hidden_columns();
		$sortable              = $this->get_sortable_columns();
		$this->_column_headers = array( $columns, $hidden, $sortable );
		$per_page              = $this->get_items_per_page( 'sende_contacts_per_page', 20 );
		$paged                 = $this->get_pagenum();
		$order_by              = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only operation.
		$order                 = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only operation.
		$search                = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only operation.

		$args = array(
			'post_type'      => 'sende_contact',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			's'              => $search,
			'orderby'        => $order_by,
			'order'          => $order,
			'post_status'    => 'any',
		);

		/**
		 * Filter the query arguments for the list table.
		 *
		 * @param array $args An associative array of arguments.
		 *
		 * @since 1.0.0
		 */
		$args = apply_filters( 'sende_contacts_table_query_args', $args );

		$this->items = sende_get_contacts( $args );
		$total       = sende_get_contacts( $args, true );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * No items found text.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No contacts found.', 'send-emails' );
	}


	/**
	 * Get the table columns
	 *
	 * @return array
	 * @since 1.0.0
	 */
	public function get_columns() {
		$columns = array(
			'cb'     => '<input type="checkbox" />',
			'email'  => __( 'Email', 'send-emails' ),
			'name'   => __( 'Name', 'send-emails' ),
			'status' => __( 'Status', 'send-emails' ),
			'tags'   => __( 'Tags', 'send-emails' ),
			'date'   => __( 'Date', 'send-emails' ),
		);

		return $columns;
	}

	/**
	 * Get hidden columns.
	 */
	public function get_hidden_columns() {
		return get_hidden_columns( get_current_screen() );
	}

	/**
	 * Get sortable columns.
	 */
	public function get_sortable_columns() {
		return array( 'email' => array( 'post_title', true ) );
	}

	/**
	 * Get primary columns email. or define the primary column email.
	 */
	public function get_primary_column_email() {
		return 'email';
	}

	/**
	 * Renders the checkbox column in the items list table.
	 *
	 * @param Object $item The current contact object.
	 *
	 * @return string Displays a checkbox.
	 * @since  1.0.0
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="ids[]" value="%d"/>', esc_attr( $item->ID ) );
	}

	/**
	 * Renders the primary email column in the items list table.
	 *
	 * @param Object $item The current contact object.
	 *
	 * @return string Displays the contact email with row actions.
	 * @since  1.0.0
	 */
	public function column_email( $item ) {
		$edit_url   = add_query_arg( array( 'edit' => $item->ID ), admin_url( 'admin.php?page=sende-contacts' ) );
		$delete_url = add_query_arg(
			array(
				'ids'    => $item->ID,
				'action' => 'delete',
			),
			admin_url( 'admin.php?page=sende-contacts' )
		);
		$item_title = sprintf( '<a href="%1$s">%2$s</a>', $edit_url, esc_html( $item->post_title ) );
		// translators: %d: key id.
		$actions['ids']     = sprintf( __( 'ID: %d', 'send-emails' ), esc_html( $item->ID ) );
		$actions['compose'] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( add_query_arg( array( 'recipient_email' => esc_html( $item->post_title ) ), admin_url( 'admin.php?page=send-emails' ) ) ), __( 'Compose', 'send-emails' ) );
		$actions['edit']    = sprintf( '<a href="%1$s">%2$s</a>', esc_url( $edit_url ), __( 'Edit', 'send-emails' ) );
		$actions['delete']  = sprintf( '<a href="%1$s">%2$s</a>', esc_url( wp_nonce_url( $delete_url, 'bulk-' . $this->_args['plural'] ) ), __( 'Delete', 'send-emails' ) );

		return sprintf( '%1$s %2$s', $item_title, $this->row_actions( $actions ) );
	}

	/**
	 * Get bulk actions.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function get_bulk_actions() {
		return array(
			'delete' => __( 'Delete', 'send-emails' ),
		);
	}

	/**
	 * Display column name.
	 *
	 * @param Object $item Item.
	 *
	 * @since 1.0.0
	 */
	protected function column_name( $item ) {
		$value      = '&mdash;';
		$first_name = get_post_meta( $item->ID, '_sende_first_name', true );
		$last_name  = get_post_meta( $item->ID, '_sende_last_name', true );
		if ( $first_name || $last_name ) {
			$value = trim( $first_name . ' ' . $last_name );
		}

		return $value;
	}

	/**
	 * Display column subscription status
	 *
	 * @param Object $item Item.
	 *
	 * @since 1.0.0
	 */
	protected function column_status( $item ) {
		$value  = '&mdash;';
		$status = get_post_meta( $item->ID, '_sende_subscription_status', true );
		if ( $status ) {
			$value = sprintf( '<span class="sende-subscription-status sende-%s">%s</span>', esc_attr( $status ), esc_html( ucfirst( $status ) ) );
		}

		return $value;
	}

	/**
	 * Display column tags
	 *
	 * @param Object $item Item.
	 *
	 * @since 1.0.0
	 */
	protected function column_tags( $item ) {
		$value = '&mdash;';
		$tags  = get_terms(
			array(
				'taxonomy'   => 'sende_contact_tag',
				'hide_empty' => false,
				'object_ids' => $item->ID,
			)
		);

		if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) {
			$tag_names = wp_list_pluck( $tags, 'name' );
			$value     = implode( ', ', array_map( 'esc_html', $tag_names ) );
		}

		return $value;
	}

	/**
	 * Display column date.
	 *
	 * @param Object $item Item.
	 *
	 * @since 1.0.0
	 */
	protected function column_date( $item ) {
		$value = '&mdash;';
		$date  = $item->post_date;
		if ( $date ) {
			$value = sprintf( '<time datetime="%s">%s</time>', esc_attr( $date ), esc_html( date_i18n( get_option( 'date_format' ) . ' | ' . get_option( 'time_format' ), strtotime( $date ) ) ) );
		}

		return $value;
	}
}
