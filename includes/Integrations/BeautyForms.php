<?php
/**
 * BeautyForms integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class BeautyForms.
 *
 * Integration with the BeautyForms block form builder.
 *
 * @since 2.3.0
 * @deprecated 2.7.0 BeautyForms is no longer maintained; Forming Forms
 *                   (Integrations\Forming) is the recommended replacement.
 *                   Kept so sites still running BeautyForms keep capturing leads.
 */
class BeautyForms extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'beautyforms';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'BeautyForms (no longer maintained)', 'send-emails' );
	}

	/**
	 * BeautyForms is no longer maintained.
	 *
	 * @since 2.7.0
	 * @return bool
	 */
	public function is_deprecated() {
		return true;
	}

	/**
	 * Whether BeautyForms is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return class_exists( '\BeautyForms\Plugin' ) || defined( 'BEAUTYFORMS_VERSION' );
	}

	/**
	 * Hook BeautyForms submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'beautyforms_submission_saved', array( $this, 'handle' ), 10, 3 );
	}

	/**
	 * Handle a BeautyForms submission.
	 *
	 * @param int    $entry_id Entry ID (0 when storage is disabled).
	 * @param array  $data Submitted data keyed by field name.
	 * @param string $form_id Form identifier.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $entry_id, $data, $form_id ) {
		$this->process( $data, $form_id );
	}
}
