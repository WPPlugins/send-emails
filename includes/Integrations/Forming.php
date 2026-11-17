<?php
/**
 * Forming Forms integration.
 *
 * @since 2.7.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Forming.
 *
 * First-class integration with Forming – Form Builder for Block Editor
 * (wordpress.org slug `forming-form-builder`). Replaces BeautyForms as the
 * recommended form builder.
 *
 * @since 2.7.0
 */
class Forming extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'forming';

	/**
	 * Constructor.
	 *
	 * @since 2.7.0
	 */
	public function __construct() {
		$this->name = __( 'Forming Forms', 'send-emails' );
	}

	/**
	 * Whether Forming is active.
	 *
	 * @since 2.7.0
	 * @return bool
	 */
	public function is_available() {
		return defined( 'FORMING_VERSION' ) || class_exists( '\Forming\Plugin' );
	}

	/**
	 * Hook Forming submissions.
	 *
	 * Forming fires `forming_submission_saved` for every valid (non-spam)
	 * submission, whether or not the entry was stored.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function register() {
		add_action( 'forming_submission_saved', array( $this, 'handle' ), 10, 3 );
	}

	/**
	 * Handle a Forming submission.
	 *
	 * @param int    $entry_id Entry post ID (0 when storage is off).
	 * @param array  $data     Submitted data keyed by field name.
	 * @param string $form_id  Form identifier.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function handle( $entry_id, $data, $form_id ) {
		$this->process( (array) $data, (string) $form_id );
	}
}
