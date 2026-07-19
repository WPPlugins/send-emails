<?php

namespace SendEmails\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The admin Actions class.
 *
 * @since 1.0.0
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
	 */
	public static function handle_send_emails() {
		check_admin_referer( 'sendemails_send_emails' );
		$referer = wp_get_referer();

		if ( ! current_user_can( 'manage_options' ) ) {
			send_emails()->flash_notice( esc_html__( 'You do not have permission to perform this action.', 'send-emails' ), 'error' );
			wp_safe_redirect( $referer );
			exit();
		}

		// Get form data.
		$subject = isset( $_POST['email_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['email_subject'] ) ) : '';
		$to      = isset( $_POST['email_to'] ) ? sanitize_text_field( wp_unslash( $_POST['email_to'] ) ) : '';
		$cc      = isset( $_POST['email_cc'] ) ? sanitize_text_field( wp_unslash( $_POST['email_cc'] ) ) : '';
		$bcc     = isset( $_POST['email_bcc'] ) ? sanitize_text_field( wp_unslash( $_POST['email_bcc'] ) ) : '';
		$message = isset( $_POST['email_message'] ) ? wp_kses_post( wp_unslash( $_POST['email_message'] ) ) : '';

		if ( empty( $to ) || empty( $subject ) ) {
			$referer = add_query_arg(
				array(
					'message' => 'error',
				),
				$referer
			);

			wp_safe_redirect( $referer );
			exit;
		}

		// Get "From" details from settings.
		$from_name  = sende_get_settings( 'from_name' );
		$from_email = sende_get_settings( 'from_email' );

		// Set up email headers.
		$headers   = array();
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
		$headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';

		if ( ! empty( $cc ) ) {
			$headers[] = 'Cc: ' . $cc;
		}

		if ( ! empty( $bcc ) ) {
			$headers[] = 'Bcc: ' . $bcc;
		}

		// Process attachments.
		$attachments = array();
		if ( ! empty( $_FILES['email_attachments']['name'][0] ) ) {
			// Process each uploaded file.
			$file_count = count( $_FILES['email_attachments']['name'] );
			for ( $i = 0; $i < $file_count; $i++ ) {
				// Check for upload errors.
				if ( isset( $_FILES['email_attachments']['error'][ $i ] ) && UPLOAD_ERR_OK === $_FILES['email_attachments']['error'][ $i ] ) {
					$tmp_name = isset( $_FILES['email_attachments']['tmp_name'][ $i ] ) ? sanitize_text_field( $_FILES['email_attachments']['tmp_name'][ $i ] ) : '';
					$name     = isset( $_FILES['email_attachments']['name'][ $i ] ) ? sanitize_file_name( $_FILES['email_attachments']['name'][ $i ] ) : '';

					if ( empty( $tmp_name ) || empty( $name ) ) {
						continue;
					}

					// Use WordPress's built-in file handling function.
					$file = array(
						'name'     => $name,
						'type'     => isset( $_FILES['email_attachments']['type'][ $i ] ) ? sanitize_text_field( $_FILES['email_attachments']['type'][ $i ] ) : '',
						'tmp_name' => $tmp_name,
						'error'    => isset( $_FILES['email_attachments']['error'][ $i ] ) ? sanitize_text_field( $_FILES['email_attachments']['error'][ $i ] ) : '',
						'size'     => isset( $_FILES['email_attachments']['size'][ $i ] ) ? sanitize_text_field( $_FILES['email_attachments']['size'][ $i ] ) : '',
					);

					$uploaded = wp_handle_upload(
						$file,
						array(
							'test_form'            => false,
							'test_upload'          => false,
							'upload_error_handler' => false,
						),
					);

					// Check if the file was successfully uploaded.
					if ( ! isset( $uploaded['error'] ) ) {
						$attachments[] = $uploaded['file'];
					}
				}
			}
		}

		// Filter to allow modification of email parameters before sending.
		/** This filter is documented in includes/Emails/Mailer.php */
		$to          = apply_filters( 'sende_email_to', $to );
		$to          = apply_filters_deprecated( 'sendemails_email_to', array( $to ), '2.6.0', 'sende_email_to' );
		$subject     = apply_filters( 'sende_email_subject', $subject );
		$subject     = apply_filters_deprecated( 'sendemails_email_subject', array( $subject ), '2.6.0', 'sende_email_subject' );
		$message     = apply_filters( 'sende_email_body', $message );
		$message     = apply_filters_deprecated( 'sendemails_email_body', array( $message ), '2.6.0', 'sende_email_body' );
		$headers     = apply_filters( 'sende_email_headers', $headers );
		$headers     = apply_filters_deprecated( 'sendemails_email_headers', array( $headers ), '2.6.0', 'sende_email_headers' );
		$attachments = apply_filters( 'sende_email_attachments', $attachments );
		$attachments = apply_filters_deprecated( 'sendemails_email_attachments', array( $attachments ), '2.6.0', 'sende_email_attachments' );

		// Send email.
		$result = wp_mail( $to, $subject, $message, $headers, $attachments );

		// Clean up email attachments after processing.
		if ( is_array( $attachments ) || ! empty( $attachments ) ) {
			foreach ( $attachments as $attachment_path ) {
				// Sanitize the file path.
				$attachment_path = wp_normalize_path( $attachment_path );

				// Verify the file exists and is within the upload's directory.
				if ( file_exists( $attachment_path ) &&
					strpos( $attachment_path, wp_normalize_path( wp_upload_dir()['basedir'] ) ) === 0 ) {
					wp_delete_file( $attachment_path );
				}
			}
		}

		// Redirect with status message.
		$referer = add_query_arg(
			array(
				'message' => $result ? 'success' : 'error',
			),
			$referer
		);

		wp_safe_redirect( $referer );
		exit;
	}

	/**
	 * Update or create a new contact.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function update_contact() {
		check_admin_referer( 'sende_update_contact' );
		$referer = wp_get_referer();

		if ( ! current_user_can( 'manage_options' ) ) {
			send_emails()->flash_notice( __( 'You do not have permission to process this action', 'send-emails' ), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		$contact_id = isset( $_POST['contact_id'] ) ? absint( wp_unslash( $_POST['contact_id'] ) ) : 0;
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$notes      = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( empty( $email ) ) {
			send_emails()->flash_notice( __( 'The email field is required. Please enter a valid email address.', 'send-emails' ), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		// Create or Update contact.
		$post_args = array(
			'post_type'    => 'sende_contact',
			'post_title'   => wp_strip_all_tags( $email ),
			'post_name'    => sanitize_title( $email ),
			'post_content' => wp_kses_post( $notes ),
			'post_status'  => 'publish',
		);

		if ( $contact_id ) {
			$post_args['ID'] = $contact_id;
		}

		// Create or update the contact post.
		$post = wp_insert_post( $post_args );

		if ( is_wp_error( $post ) ) {
			send_emails()->flash_notice( $post->get_error_message(), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		// Save meta fields.
		$first_name          = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name           = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$phone               = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$company             = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';
		$job_title           = isset( $_POST['job_title'] ) ? sanitize_text_field( wp_unslash( $_POST['job_title'] ) ) : '';
		$website             = isset( $_POST['website'] ) ? esc_url_raw( wp_unslash( $_POST['website'] ) ) : '';
		$country             = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$date_of_birth       = isset( $_POST['date_of_birth'] ) ? sanitize_text_field( wp_unslash( $_POST['date_of_birth'] ) ) : '';
		$subscription_status = isset( $_POST['subscription_status'] ) ? sanitize_text_field( wp_unslash( $_POST['subscription_status'] ) ) : 'subscribed';
		$source              = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
		$contact_tags        = isset( $_POST['contact_tags'] ) ? array_map( 'absint', $_POST['contact_tags'] ) : array();

		update_post_meta( $post, '_sende_first_name', $first_name );
		update_post_meta( $post, '_sende_last_name', $last_name );
		update_post_meta( $post, '_sende_phone', $phone );
		update_post_meta( $post, '_sende_company', $company );
		update_post_meta( $post, '_sende_job_title', $job_title );
		update_post_meta( $post, '_sende_website', $website );
		update_post_meta( $post, '_sende_country', $country );
		update_post_meta( $post, '_sende_date_of_birth', $date_of_birth );
		update_post_meta( $post, '_sende_subscription_status', $subscription_status );
		update_post_meta( $post, '_sende_source', $source );

		// Save taxonomy tags.
		wp_set_post_terms( $post, $contact_tags, 'sende_contact_tag' );

		// Flash success message and redirect.
		if ( $contact_id ) {
			send_emails()->flash_notice( __( 'Contact updated successfully.', 'send-emails' ) );
		} else {
			send_emails()->flash_notice( __( 'Contact added successfully.', 'send-emails' ) );
		}

		$referer = add_query_arg(
			array( 'edit' => absint( $post ) ),
			remove_query_arg( 'add', $referer )
		);

		wp_safe_redirect( $referer );
		exit;
	}
}
