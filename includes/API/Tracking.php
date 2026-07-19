<?php
/**
 * Tracking REST controller.
 *
 * @since 2.1.0
 * @package SendEmails\API
 */

namespace SendEmails\API;

use SendEmails\Emails\Mailer;
use SendEmails\Models\Contact;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit;

/**
 * Class Tracking.
 *
 * Public (unauthenticated) open-pixel and click-redirect endpoints. Both are
 * keyed by the non-guessable per-email token; the click redirect is
 * additionally HMAC-signed against the destination URL so it cannot be used
 * as an open redirect.
 *
 * @since 2.1.0
 */
class Tracking extends Controller {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'track';

	/**
	 * Register routes.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/open/(?P<token>[a-zA-Z0-9]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'track_open' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/unsubscribe/(?P<uuid>[a-fA-F0-9-]+)',
			array(
				// GET serves the human link in the email footer; POST serves
				// RFC 8058 one-click unsubscribe (List-Unsubscribe-Post).
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => array( $this, 'unsubscribe' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/click/(?P<token>[a-zA-Z0-9]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'track_click' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'url' => array( 'type' => 'string' ),
					'sig' => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Record an open and serve a 1x1 transparent GIF.
	 *
	 * Always serves the pixel, even for unknown tokens, so responses do not
	 * leak whether a token exists.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function track_open( $request ) {
		$email = Email::find_by_token( $request['token'] );

		if ( $email ) {
			$email->record_open();

			/**
			 * Fires when a tracked email open is recorded.
			 *
			 * Extension point: Pro records device stats here.
			 *
			 * @param Email $email The email log.
			 *
			 * @since 2.5.0
			 */
			do_action( 'sende_email_opened', $email );
		}

		nocache_headers();
		header( 'Content-Type: image/gif' );
		header( 'Content-Length: 43' );

		// 1x1 transparent GIF.
		echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		exit;
	}

	/**
	 * Unsubscribe a contact and show a minimal confirmation page.
	 *
	 * Idempotent: repeated hits (or mail-client prefetches of an already
	 * unsubscribed contact) show the same confirmation.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function unsubscribe( $request ) {
		$contact = Contact::find_by_uuid( $request['uuid'] );

		if ( $contact && 'unsubscribed' !== $contact->status ) {
			$contact->status = 'unsubscribed';
			$contact->save();

			/**
			 * Fires when a contact unsubscribes via the public link.
			 *
			 * @param Contact $contact The contact.
			 *
			 * @since 2.2.0
			 */
			do_action( 'sende_contact_unsubscribed', $contact );
		}

		// One-click (POST) clients only need the 2xx status.
		if ( 'POST' === $request->get_method() ) {
			nocache_headers();
			status_header( 200 );
			exit;
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		$title   = esc_html__( 'Unsubscribed', 'send-emails' );
		$message = $contact
			? esc_html__( 'You have been unsubscribed and will no longer receive emails from us.', 'send-emails' )
			: esc_html__( 'This unsubscribe link is invalid or has expired.', 'send-emails' );
		$home    = esc_url( home_url() );
		$site    = esc_html( get_bloginfo( 'name' ) );

		echo "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>{$title}</title><style>body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f0f0f1;color:#1e1e1e;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}main{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:32px;max-width:420px;text-align:center}a{color:#2271b1}</style></head><body><main><h1>{$title}</h1><p>{$message}</p><p><a href=\"{$home}\">{$site}</a></p></main></body></html>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All variables escaped above.
		exit;
	}

	/**
	 * Record a click and redirect to the (signature-validated) destination.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function track_click( $request ) {
		$token = (string) $request['token'];
		$url   = rawurldecode( (string) $request['url'] );
		$sig   = (string) $request['sig'];

		// Invalid or tampered links fall back to the site home page.
		if ( empty( $url )
			|| ! wp_http_validate_url( $url )
			|| ! hash_equals( Mailer::sign_url( $url, $token ), $sig ) ) {
			wp_safe_redirect( home_url() );
			exit;
		}

		$email = Email::find_by_token( $token );
		if ( $email ) {
			$email->record_click();

			/**
			 * Fires when a tracked email click is recorded.
			 *
			 * Extension point: Pro records per-link click maps here.
			 *
			 * @param Email  $email The email log.
			 * @param string $url The destination URL.
			 *
			 * @since 2.5.0
			 */
			do_action( 'sende_email_clicked', $email, $url );
		}

		nocache_headers();
		wp_redirect( esc_url_raw( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Destination is HMAC-signed at send time; external hosts are expected.
		exit;
	}
}
