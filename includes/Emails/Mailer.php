<?php
/**
 * Mailer class.
 *
 * @since 2.1.0
 * @package SendEmails\Emails
 */

namespace SendEmails\Emails;

use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Mailer.
 *
 * Single choke point wrapping wp_mail(). Every send (instant, campaign,
 * automation) goes through here so it is logged in the sende_emails table,
 * failures are captured from wp_mail_failed, and open/click tracking is
 * injected when enabled.
 *
 * @since 2.1.0
 */
class Mailer {

	/**
	 * Send an email and log the result.
	 *
	 * @param array $args Email args: to, cc, bcc, subject, message, headers,
	 *                    attachments, campaign_id, automation_id, contact_id.
	 * @param array $files Optional uploaded files in $_FILES format (key "attachments").
	 *
	 * @since 2.1.0
	 * @return Email|\WP_Error The email log on success, WP_Error on failure.
	 */
	public static function send( $args, $files = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'to'            => '',
				'cc'            => '',
				'bcc'           => '',
				'subject'       => '',
				'message'       => '',
				'headers'       => array(),
				'attachments'   => array(),
				'campaign_id'   => 0,
				'automation_id' => 0,
				'contact_id'    => 0,
			)
		);

		if ( empty( $args['to'] ) || empty( $args['subject'] ) ) {
			return new \WP_Error( 'missing_fields', __( 'Recipient and subject are required.', 'send-emails' ) );
		}

		$headers  = self::build_headers( (array) $args['headers'], $args['cc'], $args['bcc'] );
		$uploaded = self::handle_uploads( $files );

		$attachments = array_merge( (array) $args['attachments'], $uploaded );

		/**
		 * Filter the email parameters before sending.
		 *
		 * The legacy `sendemails_email_*` names still fire (deprecated since
		 * 2.6.0) so existing snippets keep working.
		 *
		 * @param mixed $value The recipient list, subject, body, headers or attachments.
		 *
		 * @since 2.6.0
		 */
		$to      = apply_filters( 'sende_email_to', $args['to'] );
		$to      = apply_filters_deprecated( 'sendemails_email_to', array( $to ), '2.6.0', 'sende_email_to' );
		$subject = apply_filters( 'sende_email_subject', $args['subject'] );
		$subject = apply_filters_deprecated( 'sendemails_email_subject', array( $subject ), '2.6.0', 'sende_email_subject' );
		$message = apply_filters( 'sende_email_body', $args['message'] );
		$message = self::normalize_body( apply_filters_deprecated( 'sendemails_email_body', array( $message ), '2.6.0', 'sende_email_body' ) );
		$headers = apply_filters( 'sende_email_headers', $headers );
		$headers = apply_filters_deprecated( 'sendemails_email_headers', array( $headers ), '2.6.0', 'sende_email_headers' );

		$attachments = apply_filters( 'sende_email_attachments', $attachments );
		$attachments = apply_filters_deprecated( 'sendemails_email_attachments', array( $attachments ), '2.6.0', 'sende_email_attachments' );

		// Link the log to a known contact when possible.
		$contact_id = (int) $args['contact_id'];
		if ( empty( $contact_id ) ) {
			$first   = current( wp_parse_list( (string) $to ) );
			$contact = $first ? Contact::find_by_email( $first ) : null;
			if ( $contact ) {
				$contact_id = $contact->get_id();
			}
		}

		// Log the send. The untracked body is stored so views and resends
		// never leak another send's tracking token. Logging is best effort;
		// a failed insert never blocks the send itself.
		$email = Email::insert(
			array(
				'campaign_id'   => (int) $args['campaign_id'],
				'automation_id' => (int) $args['automation_id'],
				'contact_id'    => $contact_id,
				'recipient'     => $to,
				'subject'       => $subject,
				'body'          => $message,
				'headers'       => array_values( (array) $headers ),
				'attachments'   => array_map( 'wp_basename', (array) $attachments ),
				'status'        => 'sending',
			)
		);
		if ( is_wp_error( $email ) ) {
			$email = null;
		}

		$body = $email ? self::add_tracking( $message, $email->token ) : $message;

		// Capture the wp_mail_failed error for this send only.
		$mail_error = '';
		$capture    = function ( $wp_error ) use ( &$mail_error ) {
			$mail_error = $wp_error->get_error_message();
		};
		add_action( 'wp_mail_failed', $capture );

		$sent = wp_mail( $to, $subject, $body, $headers, $attachments );

		remove_action( 'wp_mail_failed', $capture );

		self::cleanup_uploads( $uploaded );

		if ( $email ) {
			if ( $sent ) {
				$email->status  = 'sent';
				$email->sent_at = current_time( 'mysql' );
			} else {
				$email->status = 'failed';
				$email->error  = $mail_error ? $mail_error : __( 'The email could not be sent. Check your mail configuration.', 'send-emails' );
			}
			$email->save();

			if ( $sent ) {
				/**
				 * Fires after an email is sent and logged.
				 *
				 * @param Email $email The email log.
				 *
				 * @since 2.1.0
				 */
				do_action( 'sende_email_sent', $email );
			} else {
				/**
				 * Fires after an email send fails.
				 *
				 * @param Email $email The email log.
				 *
				 * @since 2.1.0
				 */
				do_action( 'sende_email_failed', $email );
			}
		}

		if ( ! $sent ) {
			return new \WP_Error(
				'send_failed',
				$mail_error
					? sprintf( /* translators: %s: mailer error message. */ __( 'The email could not be sent: %s', 'send-emails' ), $mail_error )
					: __( 'The email could not be sent. Check your mail configuration.', 'send-emails' )
			);
		}

		return $email ? $email : new Email();
	}

	/**
	 * Resend a logged email as a new send.
	 *
	 * @param Email $log The email log to resend.
	 *
	 * @since 2.1.0
	 * @return Email|\WP_Error
	 */
	public static function resend( Email $log ) {
		// Erased through Tools → Erase Personal Data: nothing left to send.
		if ( \SendEmails\Privacy::get_anonymous_address() === $log->recipient ) {
			return new \WP_Error( 'email_erased', __( 'This email cannot be resent because the recipient\'s personal data was erased.', 'send-emails' ) );
		}

		return self::send(
			array(
				'to'            => $log->recipient,
				'subject'       => $log->subject,
				'message'       => $log->body,
				'headers'       => (array) $log->headers,
				'campaign_id'   => $log->campaign_id,
				'automation_id' => $log->automation_id,
				'contact_id'    => $log->contact_id,
			)
		);
	}

	/**
	 * Make a body safe for the text/html content type.
	 *
	 * Bodies written as plain text (no block-level markup) get their line
	 * breaks converted to paragraphs/<br> via wpautop() so the formatting
	 * survives HTML rendering; bodies that already contain block-level HTML
	 * are left untouched, so authored HTML is never mangled.
	 *
	 * @param string $message The email body.
	 *
	 * @since 2.5.1
	 * @return string
	 */
	public static function normalize_body( $message ) {
		$message = (string) $message;

		if ( '' === trim( $message ) ) {
			return $message;
		}

		if ( ! preg_match( '/<(?:p|br|div|table|ul|ol|li|h[1-6]|blockquote|pre)\b/i', $message ) ) {
			$message = wpautop( $message );
		}

		return $message;
	}

	/**
	 * Sign a URL for the click-tracking redirect.
	 *
	 * The signature ties the destination URL to the email token so the
	 * redirect endpoint cannot be abused as an open redirect.
	 *
	 * @param string $url The destination URL.
	 * @param string $token The email tracking token.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function sign_url( $url, $token ) {
		return substr( hash_hmac( 'sha256', (string) $url, wp_salt( 'auth' ) . $token ), 0, 16 );
	}

	/**
	 * Inject open and click tracking into an HTML body.
	 *
	 * @param string $body The email body.
	 * @param string $token The email tracking token.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	protected static function add_tracking( $body, $token ) {
		if ( empty( $token ) ) {
			return $body;
		}

		if ( sende_get_settings( 'enable_click_tracking' ) ) {
			$body = preg_replace_callback(
				'/href=(["\'])(https?:\/\/[^"\']+)\1/i',
				function ( $matches ) use ( $token ) {
					$url = html_entity_decode( $matches[2], ENT_QUOTES );

					// Never rewrite our own tracking links.
					if ( false !== strpos( $url, '/sende/v1/track/' ) ) {
						return $matches[0];
					}

					$tracked = add_query_arg(
						array(
							'url' => rawurlencode( $url ),
							'sig' => self::sign_url( $url, $token ),
						),
						rest_url( 'sende/v1/track/click/' . $token )
					);

					return 'href=' . $matches[1] . esc_url( $tracked ) . $matches[1];
				},
				$body
			);
		}

		if ( sende_get_settings( 'enable_open_tracking' ) ) {
			$pixel = sprintf(
				'<img src="%s" width="1" height="1" style="display:none;" alt="" />',
				esc_url( rest_url( 'sende/v1/track/open/' . $token ) )
			);
			$body .= $pixel;
		}

		return $body;
	}

	/**
	 * Build the headers array, adding From/Cc/Bcc/Content-Type only when not
	 * already present (stored headers from a resend carry them already).
	 *
	 * @param array  $headers Base headers.
	 * @param string $cc Cc addresses.
	 * @param string $bcc Bcc addresses.
	 *
	 * @since 2.1.0
	 * @return array
	 */
	protected static function build_headers( $headers, $cc = '', $bcc = '' ) {
		$has = function ( $name ) use ( &$headers ) {
			foreach ( $headers as $header ) {
				if ( 0 === stripos( trim( (string) $header ), $name . ':' ) ) {
					return true;
				}
			}
			return false;
		};

		if ( ! $has( 'Content-Type' ) ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		}

		$from_name  = sende_get_settings( 'from_name' );
		$from_email = sende_get_settings( 'from_email' );
		if ( ! empty( $from_email ) && ! $has( 'From' ) ) {
			$headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
		}
		if ( ! empty( $cc ) && ! $has( 'Cc' ) ) {
			$headers[] = 'Cc: ' . $cc;
		}
		if ( ! empty( $bcc ) && ! $has( 'Bcc' ) ) {
			$headers[] = 'Bcc: ' . $bcc;
		}

		return $headers;
	}

	/**
	 * Store uploaded attachment files and return their paths.
	 *
	 * @param array $files Uploaded files in $_FILES format (key "attachments").
	 *
	 * @since 2.1.0
	 * @return array Paths of the stored temp files.
	 */
	protected static function handle_uploads( $files ) {
		$uploaded = array();

		if ( empty( $files['attachments'] ) || empty( $files['attachments']['name'] ) ) {
			return $uploaded;
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$names = (array) $files['attachments']['name'];
		$count = count( $names );

		for ( $i = 0; $i < $count; $i++ ) {
			if ( ! isset( $files['attachments']['error'][ $i ] ) || UPLOAD_ERR_OK !== $files['attachments']['error'][ $i ] ) {
				continue;
			}

			$file = array(
				'name'     => sanitize_file_name( $files['attachments']['name'][ $i ] ),
				'type'     => $files['attachments']['type'][ $i ],
				'tmp_name' => $files['attachments']['tmp_name'][ $i ],
				'error'    => $files['attachments']['error'][ $i ],
				'size'     => $files['attachments']['size'][ $i ],
			);

			$handled = wp_handle_upload(
				$file,
				array(
					'test_form'            => false,
					'test_upload'          => false,
					'upload_error_handler' => false,
				)
			);

			if ( ! isset( $handled['error'] ) ) {
				$uploaded[] = $handled['file'];
			}
		}

		return $uploaded;
	}

	/**
	 * Delete temp attachment uploads after the send.
	 *
	 * @param array $uploaded Paths returned by handle_uploads().
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected static function cleanup_uploads( $uploaded ) {
		$basedir = wp_normalize_path( wp_upload_dir()['basedir'] );

		foreach ( $uploaded as $path ) {
			$path = wp_normalize_path( $path );
			if ( file_exists( $path ) && 0 === strpos( $path, $basedir ) ) {
				wp_delete_file( $path );
			}
		}
	}
}
