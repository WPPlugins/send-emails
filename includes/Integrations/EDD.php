<?php
/**
 * Easy Digital Downloads integration.
 *
 * @since 2.5.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class EDD.
 *
 * Same customer sync + purchase triggers as the WooCommerce integration,
 * for Easy Digital Downloads payments.
 *
 * @since 2.5.0
 */
class EDD extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'edd';

	/**
	 * Constructor.
	 *
	 * @since 2.5.0
	 */
	public function __construct() {
		$this->name = __( 'Easy Digital Downloads', 'send-emails' );
	}

	/**
	 * Contact source for synced customers.
	 *
	 * @since 2.5.0
	 * @return string
	 */
	protected function get_source() {
		return 'edd';
	}

	/**
	 * Whether EDD is active.
	 *
	 * @since 2.5.0
	 * @return bool
	 */
	public function is_available() {
		return function_exists( 'edd_get_payment' ) || class_exists( '\Easy_Digital_Downloads' );
	}

	/**
	 * Hook completed payments.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function register() {
		add_action( 'edd_complete_purchase', array( $this, 'handle_payment' ) );
	}

	/**
	 * Sync one completed payment into the contact.
	 *
	 * @param int $payment_id The payment ID.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function handle_payment( $payment_id ) {
		$payment = edd_get_payment( $payment_id );
		if ( ! $payment || empty( $payment->email ) ) {
			return;
		}

		$contact = $this->process(
			array(
				'email'      => $payment->email,
				'first_name' => $payment->first_name,
				'last_name'  => $payment->last_name,
			),
			'payment'
		);

		if ( ! $contact ) {
			return;
		}

		$product_ids = array();
		foreach ( (array) $payment->cart_details as $item ) {
			if ( isset( $item['id'] ) ) {
				$product_ids[] = (int) $item['id'];
			}
		}

		$context = sende_record_purchase( $contact, (float) $payment->total, $product_ids, 'edd' );

		/** This action is documented in includes/Integrations/WooCommerce.php */
		do_action( 'sende_purchase', $contact, $context );
	}
}
