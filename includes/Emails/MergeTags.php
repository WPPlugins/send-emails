<?php
/**
 * Merge tags.
 *
 * @since 2.2.0
 * @package SendEmails\Emails
 */

namespace SendEmails\Emails;

use SendEmails\Models\Contact;

defined( 'ABSPATH' ) || exit;

/**
 * Class MergeTags.
 *
 * Resolves {{merge_tags}} in campaign/automation subjects and bodies per
 * contact. Unknown tags are stripped so half-personalized text never leaks.
 *
 * @since 2.2.0
 */
class MergeTags {

	/**
	 * Get the merge tag values for a contact.
	 *
	 * @param Contact|null $contact The contact, or null for a generic parse.
	 *
	 * @since 2.2.0
	 * @return array Map of tag (without braces) => replacement value.
	 */
	public static function get_values( $contact = null ) {
		$values = array(
			'email'           => $contact ? $contact->email : '',
			'first_name'      => $contact ? $contact->first_name : '',
			'last_name'       => $contact ? $contact->last_name : '',
			'full_name'       => $contact ? $contact->full_name : '',
			'company'         => $contact ? $contact->company : '',
			'phone'           => $contact ? $contact->phone : '',
			'country'         => $contact ? $contact->country : '',
			'site_name'       => get_bloginfo( 'name' ),
			'site_url'        => home_url(),
			'unsubscribe_url' => $contact ? self::get_unsubscribe_url( $contact ) : '',
		);

		/**
		 * Filter the available merge tags and their values.
		 *
		 * @param array        $values Map of tag => value.
		 * @param Contact|null $contact The contact being rendered for.
		 *
		 * @since 2.6.0 Renamed from `sendemails_merge_tags` (deprecated, still fires).
		 * @since 2.2.0
		 */
		$values = apply_filters( 'sende_merge_tags', $values, $contact );

		return apply_filters_deprecated( 'sendemails_merge_tags', array( $values, $contact ), '2.6.0', 'sende_merge_tags' );
	}

	/**
	 * Replace merge tags in a text for a contact.
	 *
	 * @param string       $text Text containing {{merge_tags}}.
	 * @param Contact|null $contact The contact.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	public static function parse( $text, $contact = null ) {
		$text = (string) $text;
		if ( false === strpos( $text, '{{' ) ) {
			return $text;
		}

		$replacements = array();
		foreach ( self::get_values( $contact ) as $tag => $value ) {
			$replacements[ '{{' . $tag . '}}' ] = (string) $value;
		}

		$text = strtr( $text, $replacements );

		// Strip unknown tags.
		return preg_replace( '/\{\{\s*[a-z0-9_]+\s*\}\}/i', '', $text );
	}

	/**
	 * Get the public unsubscribe URL for a contact.
	 *
	 * The contact UUID is non-guessable, so it doubles as the token.
	 *
	 * @param Contact $contact The contact.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	public static function get_unsubscribe_url( Contact $contact ) {
		return rest_url( 'sende/v1/unsubscribe/' . $contact->uuid );
	}
}
