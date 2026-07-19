<?php
/**
 * WooCommerce integration.
 *
 * @since 2.5.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

use SendEmails\Models\Contact;

defined( 'ABSPATH' ) || exit;

/**
 * Class WooCommerce.
 *
 * Syncs paying customers to contacts (opt-in via the enable toggle), stores
 * order aggregates as contact meta, fires the purchase automation triggers
 * and attributes revenue to tracked email clicks.
 *
 * @since 2.5.0
 */
class WooCommerce extends FormIntegration {

	/**
	 * Integration ID.
	 *
	 * @var string
	 */
	protected $id = 'woocommerce';

	/**
	 * Constructor.
	 *
	 * @since 2.5.0
	 */
	public function __construct() {
		$this->name = __( 'WooCommerce', 'send-emails' );
	}

	/**
	 * Contact source for synced customers.
	 *
	 * @since 2.5.0
	 * @return string
	 */
	protected function get_source() {
		return 'woocommerce';
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * @since 2.5.0
	 * @return bool
	 */
	public function is_available() {
		return class_exists( '\WooCommerce' );
	}

	/**
	 * Hook paid orders.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_order_status_processing', array( $this, 'handle_order' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'handle_order' ) );
	}

	/**
	 * Sync one paid order into the contact.
	 *
	 * @param int $order_id The order ID.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function handle_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_sende_synced' ) ) {
			return;
		}

		// Sync exactly once, even when the order passes through both
		// processing and completed.
		$order->update_meta_data( '_sende_synced', time() );
		$order->save();

		$contact = $this->process(
			array(
				'email'      => $order->get_billing_email(),
				'first_name' => $order->get_billing_first_name(),
				'last_name'  => $order->get_billing_last_name(),
				'phone'      => $order->get_billing_phone(),
				'company'    => $order->get_billing_company(),
				'country'    => $order->get_billing_country(),
			),
			'order'
		);

		if ( ! $contact ) {
			return;
		}

		$product_ids = array();
		foreach ( $order->get_items() as $item ) {
			$product_ids[] = (int) $item->get_product_id();
		}

		$context = sende_record_purchase( $contact, (float) $order->get_total(), $product_ids, 'woocommerce' );

		/**
		 * Fires when a purchase is synced to a contact (Woo or EDD).
		 *
		 * The automations engine fires the order_placed / first_purchase /
		 * product_purchased triggers from here.
		 *
		 * @param Contact $contact The contact.
		 * @param array   $context { source, total, product_ids, first }.
		 *
		 * @since 2.5.0
		 */
		do_action( 'sende_purchase', $contact, $context );
	}
}
