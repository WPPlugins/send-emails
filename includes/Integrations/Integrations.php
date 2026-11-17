<?php
/**
 * Integrations manager.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Class Integrations.
 *
 * Registry of form integrations. Loaded on the frontend too (submissions
 * happen there), but an integration's hooks are only registered when its
 * target plugin is active AND the integration is enabled — inactive
 * integrations add zero runtime cost.
 *
 * @since 2.3.0
 */
class Integrations {

	/**
	 * The single instance.
	 *
	 * @since 2.3.0
	 * @var self|null
	 */
	protected static $instance = null;

	/**
	 * Integration instances keyed by ID.
	 *
	 * @since 2.3.0
	 * @var FormIntegration[]
	 */
	protected $integrations = array();

	/**
	 * Get (and boot) the single instance.
	 *
	 * @since 2.3.0
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor: instantiate all integrations, register the active +
	 * enabled ones.
	 *
	 * @since 2.3.0
	 */
	protected function __construct() {
		/**
		 * Filter the registered form integration classes.
		 *
		 * Extension point: add-ons register their own FormIntegration
		 * subclasses here.
		 *
		 * @param array $classes List of class names.
		 *
		 * @since 2.3.0
		 */
		$classes = apply_filters(
			'sende_form_integrations',
			array(
				Forming::class,
				BeautyForms::class,
				ContactForm7::class,
				WPForms::class,
				GravityForms::class,
				NinjaForms::class,
				FluentForms::class,
				Formidable::class,
				WordPressCore::class,
				WooCommerce::class,
				EDD::class,
			)
		);

		foreach ( $classes as $class ) {
			if ( ! class_exists( $class ) || ! is_subclass_of( $class, FormIntegration::class ) ) {
				continue;
			}

			$integration = new $class();

			// Unmaintained plugins are only listed while they are still active.
			if ( $integration->is_deprecated() && ! $integration->is_available() ) {
				continue;
			}

			$this->integrations[ $integration->get_id() ] = $integration;

			if ( $integration->is_available() && $integration->is_enabled() ) {
				$integration->register();
			}
		}
	}

	/**
	 * Get all integrations.
	 *
	 * @since 2.3.0
	 * @return FormIntegration[]
	 */
	public function get_all() {
		return $this->integrations;
	}

	/**
	 * Get one integration by ID.
	 *
	 * @param string $id Integration ID.
	 *
	 * @since 2.3.0
	 * @return FormIntegration|null
	 */
	public function get( $id ) {
		return isset( $this->integrations[ $id ] ) ? $this->integrations[ $id ] : null;
	}
}
