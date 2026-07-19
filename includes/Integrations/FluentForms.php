<?php
/**
 * Fluent Forms integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class FluentForms.
 *
 * @since 2.3.0
 */
class FluentForms extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'fluentforms';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'Fluent Forms', 'send-emails' );
	}

	/**
	 * Whether Fluent Forms is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return defined( 'FLUENTFORM' );
	}

	/**
	 * Hook Fluent Forms submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'fluentform/submission_inserted', array( $this, 'handle' ), 10, 3 );
		// Pre-5.x hook name kept for older installs.
		add_action( 'fluentform_submission_inserted', array( $this, 'handle' ), 10, 3 );
	}

	/**
	 * Handle a Fluent Forms submission.
	 *
	 * @param int    $entry_id Entry ID.
	 * @param array  $form_data Submitted data keyed by field name.
	 * @param object $form The form.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $entry_id, $form_data, $form ) {
		// Guard against both hook aliases firing on newer versions.
		static $handled = array();
		if ( isset( $handled[ $entry_id ] ) ) {
			return;
		}
		$handled[ $entry_id ] = true;

		$this->process( (array) $form_data, isset( $form->id ) ? $form->id : '' );
	}
}
