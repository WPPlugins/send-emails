<?php
/**
 * Abstract form integration.
 *
 * @since 2.3.0
 * @package SendEmails\Integrations
 */

namespace SendEmails\Integrations;

use SendEmails\Models\Contact;

defined( 'ABSPATH' ) || exit;

/**
 * Class FormIntegration.
 *
 * Base class for form plugin integrations: detect the target plugin, hook
 * its submission event, map submitted fields to contact fields (explicit
 * mapping with auto-detection fallback), honor the opt-in field, then
 * create or update the contact and append the configured tags.
 *
 * @since 2.3.0
 */
abstract class FormIntegration {

	/**
	 * Integration ID, e.g. "cf7".
	 *
	 * @since 2.3.0
	 * @var string
	 */
	protected $id;

	/**
	 * Human-readable name, e.g. "Contact Form 7".
	 *
	 * @since 2.3.0
	 * @var string
	 */
	protected $name;

	/**
	 * Get the integration ID.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Get the integration name.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_name() {
		return $this->name;
	}

	/**
	 * Whether the target plugin is active.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	abstract public function is_available();

	/**
	 * Whether the target plugin is no longer maintained. Deprecated
	 * integrations keep working while their plugin is active but are hidden
	 * otherwise, and the UI suggests the replacement.
	 *
	 * @since 2.7.0
	 * @return bool
	 */
	public function is_deprecated() {
		return false;
	}

	/**
	 * Hook the target plugin's submission event. Called only when the
	 * integration is available AND enabled — inactive integrations cost
	 * nothing at runtime.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	abstract public function register();

	/**
	 * Get the stored settings for this integration.
	 *
	 * @since 2.3.0
	 * @return array { enabled, tag_ids, optin_field, field_map }
	 */
	public function get_settings() {
		$all = get_option( 'sende_integrations', array() );

		return wp_parse_args(
			isset( $all[ $this->id ] ) ? (array) $all[ $this->id ] : array(),
			array(
				'enabled'     => false,
				'tag_ids'     => array(),
				'optin_field' => '',
				'field_map'   => array(),
			)
		);
	}

	/**
	 * Whether the integration is enabled in settings.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_enabled() {
		$settings = $this->get_settings();

		return ! empty( $settings['enabled'] );
	}

	/**
	 * Process a submission: opt-in check, field mapping, contact upsert,
	 * tag assignment.
	 *
	 * @param array  $data Submitted data as a field-name => value map.
	 * @param string $form_id Optional form identifier for the action hook.
	 *
	 * @since 2.3.0
	 * @return Contact|null The created/updated contact, or null when skipped.
	 */
	protected function process( $data, $form_id = '' ) {
		$data     = $this->normalize( (array) $data );
		$settings = $this->get_settings();

		// Only subscribe when the visitor consented, when an opt-in field
		// is configured.
		if ( ! empty( $settings['optin_field'] ) && empty( $data[ $settings['optin_field'] ] ) ) {
			return null;
		}

		$mapped = $this->map_fields( $data, (array) $settings['field_map'] );

		if ( empty( $mapped['email'] ) || ! is_email( $mapped['email'] ) ) {
			return null;
		}

		$contact = Contact::find_by_email( $mapped['email'] );

		if ( ! $contact ) {
			$mapped['source'] = $this->get_source();
			$mapped['status'] = 'subscribed';

			$contact = Contact::insert( $mapped );
			if ( is_wp_error( $contact ) ) {
				return null;
			}
		} else {
			// Existing contacts are updated, never duplicated: fill fields
			// that are still empty, but never overwrite curated data.
			foreach ( $mapped as $field => $value ) {
				if ( 'email' !== $field && '' !== $value && empty( $contact->$field ) ) {
					$contact->$field = $value;
				}
			}
			$contact->save();
		}

		// Append (never replace) the configured tags.
		$tag_ids = wp_parse_id_list( $settings['tag_ids'] );
		if ( ! empty( $tag_ids ) ) {
			$contact->set_tag_ids( array_merge( $contact->get_tag_ids(), $tag_ids ) );
		}

		/**
		 * Fires after a form submission created or updated a contact.
		 *
		 * Automation triggers listen here.
		 *
		 * @param Contact $contact The contact.
		 * @param array   $data The normalized submitted data.
		 * @param string  $integration The integration ID.
		 * @param string  $form_id The form identifier.
		 *
		 * @since 2.6.0 Renamed from `sendemails_form_submitted` (deprecated, still fires).
		 * @since 2.3.0
		 */
		do_action( 'sende_form_submitted', $contact, $data, $this->id, (string) $form_id );
		do_action_deprecated( 'sendemails_form_submitted', array( $contact, $data, $this->id, (string) $form_id ), '2.6.0', 'sende_form_submitted' );

		return $contact;
	}

	/**
	 * The contact "source" value recorded for contacts this integration
	 * creates. Commerce integrations override it (they are not forms).
	 *
	 * @since 2.5.0
	 * @return string
	 */
	protected function get_source() {
		return 'form:' . $this->id;
	}

	/**
	 * Flatten a submission to a one-level string map.
	 *
	 * @param array $data Raw submitted data.
	 *
	 * @since 2.3.0
	 * @return array
	 */
	protected function normalize( $data ) {
		$normalized = array();

		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				// One level of nesting (e.g. Fluent Forms "names").
				foreach ( $value as $sub_key => $sub_value ) {
					if ( is_scalar( $sub_value ) ) {
						$normalized[ $key . '.' . $sub_key ] = (string) $sub_value;
					}
				}
				$normalized[ $key ] = implode( ', ', array_filter( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) );
			} elseif ( is_scalar( $value ) ) {
				$normalized[ $key ] = (string) $value;
			}
		}

		return $normalized;
	}

	/**
	 * Map submitted fields to contact fields.
	 *
	 * The explicit field map (contact field => form field name) wins;
	 * anything unmapped falls back to name/value heuristics.
	 *
	 * @param array $data Normalized submitted data.
	 * @param array $field_map Explicit mapping from settings.
	 *
	 * @since 2.3.0
	 * @return array Contact fields.
	 */
	protected function map_fields( $data, $field_map ) {
		$mapped = array();

		foreach ( self::get_mappable_fields() as $contact_field => $label ) {
			if ( ! empty( $field_map[ $contact_field ] ) && isset( $data[ $field_map[ $contact_field ] ] ) ) {
				$mapped[ $contact_field ] = sanitize_text_field( $data[ $field_map[ $contact_field ] ] );
			}
		}

		// Auto-detect the rest by field-name heuristics.
		$patterns = array(
			'email'      => '/e.?mail/i',
			'first_name' => '/first.?name|fname|vorname/i',
			'last_name'  => '/last.?name|lname|surname|nachname/i',
			'phone'      => '/phone|tel|mobile/i',
			'company'    => '/company|organi[sz]ation|business/i',
			'website'    => '/website|site.?url|homepage/i',
			'country'    => '/country/i',
		);

		foreach ( $patterns as $contact_field => $pattern ) {
			if ( isset( $mapped[ $contact_field ] ) ) {
				continue;
			}
			foreach ( $data as $key => $value ) {
				if ( '' !== $value && preg_match( $pattern, (string) $key ) ) {
					$mapped[ $contact_field ] = sanitize_text_field( $value );
					break;
				}
			}
		}

		// Email fallback: first value that looks like an email address.
		if ( empty( $mapped['email'] ) ) {
			foreach ( $data as $value ) {
				if ( is_email( $value ) ) {
					$mapped['email'] = $value;
					break;
				}
			}
		}

		// A single "name" field splits into first/last.
		if ( empty( $mapped['first_name'] ) ) {
			foreach ( $data as $key => $value ) {
				if ( '' !== $value && preg_match( '/^(your.?)?(full.?)?name$/i', (string) $key ) ) {
					$parts                = explode( ' ', sanitize_text_field( $value ), 2 );
					$mapped['first_name'] = $parts[0];
					if ( empty( $mapped['last_name'] ) && isset( $parts[1] ) ) {
						$mapped['last_name'] = $parts[1];
					}
					break;
				}
			}
		}

		return array_filter( $mapped, 'strlen' );
	}

	/**
	 * Contact fields offered in the mapping UI.
	 *
	 * @since 2.3.0
	 * @return array
	 */
	public static function get_mappable_fields() {
		return array(
			'email'      => __( 'Email', 'send-emails' ),
			'first_name' => __( 'First name', 'send-emails' ),
			'last_name'  => __( 'Last name', 'send-emails' ),
			'phone'      => __( 'Phone', 'send-emails' ),
			'company'    => __( 'Company', 'send-emails' ),
			'website'    => __( 'Website', 'send-emails' ),
			'country'    => __( 'Country', 'send-emails' ),
		);
	}
}
