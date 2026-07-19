<?php
/**
 * Formidable Forms integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Formidable.
 *
 * @since 2.3.0
 */
class Formidable extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'formidable';

	/**
	 * Constructor.
	 *
	 * @since 2.3.0
	 */
	public function __construct() {
		$this->name = __( 'Formidable Forms', 'send-emails' );
	}

	/**
	 * Whether Formidable is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_available() {
		return class_exists( '\FrmHooksController' );
	}

	/**
	 * Hook Formidable submissions.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function register() {
		add_action( 'frm_after_create_entry', array( $this, 'handle' ), 30, 2 );
	}

	/**
	 * Handle a Formidable submission.
	 *
	 * @param int $entry_id Entry ID.
	 * @param int $form_id Form ID.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public function handle( $entry_id, $form_id ) {
		if ( ! class_exists( '\FrmEntryMeta' ) || ! class_exists( '\FrmField' ) ) {
			return;
		}

		$data  = array();
		$metas = \FrmEntryMeta::get_entry_meta_info( $entry_id );

		foreach ( (array) $metas as $meta ) {
			$field = \FrmField::getOne( $meta->field_id );
			if ( $field ) {
				$key          = ! empty( $field->name ) ? $field->name : $field->field_key;
				$data[ $key ] = maybe_unserialize( $meta->meta_value );
			}
		}

		$this->process( $data, $form_id );
	}
}
