<?php

namespace SendEmails\Admin;

use SendEmails\Emails\Mailer;
use SendEmails\Models\Contact;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The admin Actions class.
 *
 * Legacy v1.x `admin-post.php` handlers. The React admin uses the REST API;
 * these remain as thin wrappers over the v2 code (Mailer / Contact model) so
 * old bookmarked forms and custom snippets keep working.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use the `sende/v1` REST API.
 * @package SendEmails/Admin
 */
class Actions {

	/**
	 * Actions constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_post_sendemails_send_emails', array( __CLASS__, 'handle_send_emails' ) );
		add_action( 'admin_post_sende_update_contact', array( __CLASS__, 'update_contact' ) );
	}

	/**
	 * Handle send emails.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_send_emails() {
		check_admin_referer( 'sendemails_send_emails' );
		$referer = wp_get_referer();

		if ( ! current_user_can( sende_get_capability() ) ) {
			send_emails()->flash_notice( esc_html__( 'You do not have permission to perform this action.', 'send-emails' ), 'error' );
			wp_safe_redirect( $referer );
			exit();
		}

		$files = array();
		if ( ! empty( $_FILES['email_attachments']['name'][0] ) ) {
			$files['attachments'] = $_FILES['email_attachments']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by wp_handle_upload() inside Mailer.
		}

		// Mailer applies the sende_email_* filters, logging and tracking.
		$result = Mailer::send(
			array(
				'to'      => isset( $_POST['email_to'] ) ? sanitize_text_field( wp_unslash( $_POST['email_to'] ) ) : '',
				'cc'      => isset( $_POST['email_cc'] ) ? sanitize_text_field( wp_unslash( $_POST['email_cc'] ) ) : '',
				'bcc'     => isset( $_POST['email_bcc'] ) ? sanitize_text_field( wp_unslash( $_POST['email_bcc'] ) ) : '',
				'subject' => isset( $_POST['email_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['email_subject'] ) ) : '',
				'message' => isset( $_POST['email_message'] ) ? wp_kses_post( wp_unslash( $_POST['email_message'] ) ) : '',
			),
			$files
		);

		$sent    = ! is_wp_error( $result ) && 'failed' !== $result->status;
		$referer = add_query_arg( array( 'message' => $sent ? 'success' : 'error' ), $referer );

		wp_safe_redirect( $referer );
		exit;
	}

	/**
	 * Update or create a contact.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function update_contact() {
		check_admin_referer( 'sende_update_contact' );
		$referer = wp_get_referer();

		if ( ! current_user_can( sende_get_capability() ) ) {
			send_emails()->flash_notice( __( 'You do not have permission to process this action', 'send-emails' ), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		$contact_id = isset( $_POST['contact_id'] ) ? absint( wp_unslash( $_POST['contact_id'] ) ) : 0;
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		if ( empty( $email ) ) {
			send_emails()->flash_notice( __( 'The email field is required. Please enter a valid email address.', 'send-emails' ), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		$text_fields = array( 'first_name', 'last_name', 'phone', 'company', 'job_title', 'country', 'date_of_birth', 'source' );
		$data        = array( 'email' => $email );
		foreach ( $text_fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				$data[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
			}
		}
		if ( isset( $_POST['website'] ) ) {
			$data['website'] = esc_url_raw( wp_unslash( $_POST['website'] ) );
		}
		if ( isset( $_POST['notes'] ) ) {
			$data['notes'] = sanitize_textarea_field( wp_unslash( $_POST['notes'] ) );
		}
		if ( isset( $_POST['subscription_status'] ) ) {
			$status = sanitize_key( wp_unslash( $_POST['subscription_status'] ) );
			if ( array_key_exists( $status, Contact::get_statuses() ) ) {
				$data['status'] = $status;
			}
		}

		$contact = $contact_id ? Contact::find( $contact_id ) : Contact::find_by_email( $email );
		if ( $contact ) {
			$contact->fill( $data );
			$saved = $contact->save();
		} else {
			$contact = Contact::insert( $data );
			$saved   = is_wp_error( $contact ) ? $contact : true;
		}

		if ( is_wp_error( $saved ) ) {
			send_emails()->flash_notice( $saved->get_error_message(), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		if ( isset( $_POST['contact_tags'] ) ) {
			$contact->set_tag_ids( array_map( 'absint', (array) wp_unslash( $_POST['contact_tags'] ) ) );
		}

		send_emails()->flash_notice( $contact_id ? __( 'Contact updated successfully.', 'send-emails' ) : __( 'Contact added successfully.', 'send-emails' ) );

		wp_safe_redirect( add_query_arg( array( 'edit' => $contact->get_id() ), remove_query_arg( 'add', $referer ) ) );
		exit;
	}
}
