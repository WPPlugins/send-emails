<?php
/**
 * Contact Form 7 integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class ContactForm7.
 *
 * @since 2.3.0
 */
class ContactForm7 extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'cf7';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'Contact Form 7', 'send-emails' );
	}

	/**
	 * Whether Contact Form 7 is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return class_exists( '\WPCF7' );
	}

	/**
	 * Hook CF7 submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'wpcf7_mail_sent', array( $this, 'handle' ) );
	}

	/**
	 * Handle a CF7 submission.
	 *
	 * @param \WPCF7_ContactForm $contact_form The submitted form.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $contact_form ) {
		if ( ! class_exists( '\WPCF7_Submission' ) ) {
			return;
		}

		$submission = \WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}

		$this->process( $submission->get_posted_data(), $contact_form->id() );
	}
}
