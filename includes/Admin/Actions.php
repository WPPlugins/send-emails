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
		$from_name  = sendemails_get_settings( 'from_name' );
		$from_email = sendemails_get_settings( 'from_email' );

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
		$to          = apply_filters( 'sendemails_email_to', $to );
		$subject     = apply_filters( 'sendemails_email_subject', $subject );
		$message     = apply_filters( 'sendemails_email_body', $message );
		$headers     = apply_filters( 'sendemails_email_headers', $headers );
		$attachments = apply_filters( 'sendemails_email_attachments', $attachments );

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
}
