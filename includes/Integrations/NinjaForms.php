<?php
/**
 * Ninja Forms integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class NinjaForms.
 *
 * @since 2.3.0
 */
class NinjaForms extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'ninjaforms';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'Ninja Forms', 'send-emails' );
	}

	/**
	 * Whether Ninja Forms is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return function_exists( 'Ninja_Forms' );
	}

	/**
	 * Hook Ninja Forms submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'ninja_forms_after_submission', array( $this, 'handle' ) );
	}

	/**
	 * Handle a Ninja Forms submission.
	 *
	 * @param array $form_data Submission data with a "fields" list.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $form_data ) {
		$data = array();

		foreach ( (array) ( isset( $form_data['fields'] ) ? $form_data['fields'] : array() ) as $field ) {
			if ( isset( $field['key'], $field['value'] ) ) {
				$data[ $field['key'] ] = $field['value'];
			}
		}

		$this->process( $data, isset( $form_data['form_id'] ) ? $form_data['form_id'] : '' );
	}
}
