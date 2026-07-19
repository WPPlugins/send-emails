<?php
/**
 * WPForms integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class WPForms.
 *
 * @since 2.3.0
 */
class WPForms extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'wpforms';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'WPForms', 'send-emails' );
	}

	/**
	 * Whether WPForms is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return function_exists( 'wpforms' );
	}

	/**
	 * Hook WPForms submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'wpforms_process_complete', array( $this, 'handle' ), 10, 4 );
	}

	/**
	 * Handle a WPForms submission.
	 *
	 * @param array $fields Submitted fields (id, name, value, type).
	 * @param array $entry The raw entry.
	 * @param array $form_data Form settings.
	 * @param int   $entry_id Entry ID.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $fields, $entry, $form_data, $entry_id ) {
		$data = array();
		foreach ( (array) $fields as $field ) {
			if ( isset( $field['name'], $field['value'] ) ) {
				$data[ $field['name'] ] = $field['value'];
			}
		}

		$this->process( $data, isset( $form_data['id'] ) ? $form_data['id'] : '' );
	}
}
