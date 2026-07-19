<?php
/**
 * Gravity Forms integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class GravityForms.
 *
 * @since 2.3.0
 */
class GravityForms extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'gravityforms';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'Gravity Forms', 'send-emails' );
	}

	/**
	 * Whether Gravity Forms is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return class_exists( '\GFForms' );
	}

	/**
	 * Hook Gravity Forms submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'gform_after_submission', array( $this, 'handle' ), 10, 2 );
	}

	/**
	 * Handle a Gravity Forms submission.
	 *
	 * @param array $entry The entry (field values keyed by field ID).
	 * @param array $form The form definition.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $entry, $form ) {
		$data = array();

		foreach ( (array) $form['fields'] as $field ) {
			$id    = (string) $field->id;
			$label = ! empty( $field->label ) ? $field->label : $id;
			$value = isset( $entry[ $id ] ) ? $entry[ $id ] : '';

			// Composite fields (name, address) store per-input values as
			// "{id}.{input}" keys.
			if ( '' === $value || is_array( $value ) ) {
				$parts = array();
				foreach ( $entry as $key => $input_value ) {
					if ( 0 === strpos( (string) $key, $id . '.' ) && '' !== $input_value ) {
						$parts[] = $input_value;
					}
				}
				if ( ! empty( $parts ) ) {
					$value = implode( ' ', $parts );
				}
			}

			if ( '' !== $value && ! is_array( $value ) ) {
				$data[ $label ] = $value;
			}
		}

		$this->process( $data, isset( $form['id'] ) ? $form['id'] : '' );
	}
}
