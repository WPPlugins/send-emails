<?php
/**
 * Email template library: built-in designs + saved templates.
 *
 * @since 2.8.0
 * @package SendEmails\Emails
 */

namespace SendEmails\Emails;

use SendEmails\Models\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Class Templates.
 *
 * Built-in designs are code (translatable, never stored); saved templates
 * live in `sende_templates`. Both reach the admin app in one shape:
 * `{ id, source, title, description, html, category, pro }`.
 *
 * Every design uses inline styles and tables only: email clients ignore
 * <style> blocks and wp_kses_post() keeps `style` and table markup.
 *
 * @since 2.8.0
 */
class Templates {

	/**
	 * Accent colour used by the built-in designs.
	 *
	 * @var string
	 */
	const ACCENT = '#3858e9';

	/**
	 * Wrap content in a centred, email-client-safe 600px card.
	 *
	 * @param string $inner Inner HTML.
	 *
	 * @since 2.8.0
	 * @return string
	 */
	public static function frame( $inner ) {
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 0;"><tbody><tr><td align="center">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;"><tbody><tr><td style="padding:32px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#1e1e1e;">'
			. $inner
			. '</td></tr></tbody></table></td></tr></tbody></table>';
	}

	/**
	 * A call-to-action button.
	 *
	 * @param string $text Button text.
	 * @param string $url  Link (defaults to the site home page).
	 *
	 * @since 2.8.0
	 * @return string
	 */
	public static function button( $text, $url = '{{site_url}}' ) {
		return '<p style="margin:24px 0;"><a href="' . esc_attr( $url ) . '" style="display:inline-block;padding:12px 24px;background:' . self::ACCENT . ';color:#ffffff;text-decoration:none;border-radius:4px;font-weight:bold;">' . esc_html( $text ) . '</a></p>';
	}

	/**
	 * Heading helper.
	 *
	 * @param string $text  Heading text.
	 * @param int    $level 1 or 2.
	 *
	 * @since 2.8.0
	 * @return string
	 */
	public static function heading( $text, $level = 1 ) {
		$style = 1 === $level ? 'margin:0 0 16px;font-size:24px;line-height:1.3;' : 'margin:24px 0 8px;font-size:18px;line-height:1.3;';

		return sprintf( '<h%1$d style="%2$s">%3$s</h%1$d>', $level, $style, esc_html( $text ) );
	}

	/**
	 * Paragraph helper (text is escaped; merge tags pass through).
	 *
	 * @param string $text Paragraph text.
	 *
	 * @since 2.8.0
	 * @return string
	 */
	public static function p( $text ) {
		return '<p style="margin:0 0 16px;">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Built-in designs (free + add-on designs registered via the filter).
	 *
	 * @since 2.8.0
	 * @return array[]
	 */
	public static function get_builtin() {
		$sign_off = '<p style="margin:24px 0 0;">' . esc_html__( 'Thanks,', 'send-emails' ) . '<br>{{site_name}}</p>';

		$templates = array(
			array(
				'id'          => 'builtin-plain',
				'title'       => __( 'Plain message', 'send-emails' ),
				'description' => __( 'A simple personal note, no design.', 'send-emails' ),
				'category'    => 'basic',
				'html'        => self::p( __( 'Hi {{first_name}},', 'send-emails' ) )
					. self::p( __( 'Write your message here.', 'send-emails' ) )
					. $sign_off,
			),
			array(
				'id'          => 'builtin-welcome',
				'title'       => __( 'Welcome', 'send-emails' ),
				'description' => __( 'Greet new subscribers and set expectations.', 'send-emails' ),
				'category'    => 'onboarding',
				'html'        => self::frame(
					self::heading( __( 'Welcome to {{site_name}}!', 'send-emails' ) )
					. self::p( __( 'Hi {{first_name}},', 'send-emails' ) )
					. self::p( __( 'Thanks for subscribing. You will hear from us about once a month with news, tips and the occasional special offer.', 'send-emails' ) )
					. self::p( __( 'While you are here, take a look at what is new:', 'send-emails' ) )
					. self::button( __( 'Visit the site', 'send-emails' ) )
					. $sign_off
				),
			),
			array(
				'id'          => 'builtin-newsletter',
				'title'       => __( 'Newsletter', 'send-emails' ),
				'description' => __( 'A headline, two stories and a button.', 'send-emails' ),
				'category'    => 'newsletter',
				'html'        => self::frame(
					self::heading( __( 'This month at {{site_name}}', 'send-emails' ) )
					. self::p( __( 'Hi {{first_name}},', 'send-emails' ) )
					. self::p( __( 'Here is a quick round-up of what is new.', 'send-emails' ) )
					. self::heading( __( 'Story one', 'send-emails' ), 2 )
					. self::p( __( 'A short summary that makes readers want more.', 'send-emails' ) )
					. self::heading( __( 'Story two', 'send-emails' ), 2 )
					. self::p( __( 'Another highlight worth sharing.', 'send-emails' ) )
					. self::button( __( 'Read more', 'send-emails' ) )
				),
			),
			array(
				'id'          => 'builtin-announcement',
				'title'       => __( 'Announcement', 'send-emails' ),
				'description' => __( 'One big message with a call to action.', 'send-emails' ),
				'category'    => 'announcement',
				'html'        => self::frame(
					'<p style="margin:0 0 8px;font-size:13px;letter-spacing:1px;text-transform:uppercase;color:' . self::ACCENT . ';">' . esc_html__( 'Announcement', 'send-emails' ) . '</p>'
					. self::heading( __( 'Something new is here', 'send-emails' ) )
					. self::p( __( 'Hi {{first_name}},', 'send-emails' ) )
					. self::p( __( 'Tell your subscribers what changed and why it matters to them.', 'send-emails' ) )
					. self::button( __( 'Check it out', 'send-emails' ) )
				),
			),
		);

		/**
		 * Filter the built-in email template designs.
		 *
		 * Extension point: Send Emails Pro adds its premium designs here
		 * (`'pro' => true`). Each design: id (unique, e.g. `pro-launch`),
		 * title, description, category, html.
		 *
		 * @param array[] $templates Designs.
		 *
		 * @since 2.8.0
		 */
		$templates = (array) apply_filters( 'sende_builtin_email_templates', $templates );

		return array_values(
			array_map(
				static function ( $template ) {
					return wp_parse_args(
						$template,
						array(
							'id'          => '',
							'source'      => 'builtin',
							'title'       => '',
							'description' => '',
							'category'    => 'basic',
							'html'        => '',
							'pro'         => false,
						)
					);
				},
				array_filter(
					$templates,
					static function ( $template ) {
						return is_array( $template ) && ! empty( $template['id'] ) && ! empty( $template['html'] );
					}
				)
			)
		);
	}

	/**
	 * Premium designs advertised (locked) while Send Emails Pro is not
	 * active. Names only — the designs ship with Pro.
	 *
	 * @since 2.8.0
	 * @return array[]
	 */
	public static function get_pro_previews() {
		return array(
			array(
				'id'          => 'pro-launch',
				'title'       => __( 'Product launch', 'send-emails' ),
				'description' => __( 'Hero banner, feature list and a bold button.', 'send-emails' ),
			),
			array(
				'id'          => 'pro-sale',
				'title'       => __( 'Sale & promotion', 'send-emails' ),
				'description' => __( 'A big discount, a coupon code block and urgency.', 'send-emails' ),
			),
			array(
				'id'          => 'pro-event',
				'title'       => __( 'Event invitation', 'send-emails' ),
				'description' => __( 'Date, time and place with an RSVP button.', 'send-emails' ),
			),
			array(
				'id'          => 'pro-review',
				'title'       => __( 'Review request', 'send-emails' ),
				'description' => __( 'Ask happy customers for a star rating.', 'send-emails' ),
			),
			array(
				'id'          => 'pro-digest',
				'title'       => __( 'Weekly digest', 'send-emails' ),
				'description' => __( 'Three article cards in a clean digest layout.', 'send-emails' ),
			),
		);
	}

	/**
	 * Saved templates in editor shape (newest first, max 200).
	 *
	 * @since 2.8.0
	 * @return array[]
	 */
	public static function get_saved() {
		return array_map(
			static function ( Template $template ) {
				return $template->to_editor();
			},
			Template::results(
				array(
					'per_page' => 200,
					'orderby'  => 'id',
					'order'    => 'DESC',
				)
			)
		);
	}

	/**
	 * Everything the admin app needs, for the boot data.
	 *
	 * @since 2.8.0
	 * @return array
	 */
	public static function get_boot_data() {
		return array(
			'builtin'     => self::get_builtin(),
			'saved'       => self::get_saved(),
			'proPreviews' => self::get_pro_previews(),
		);
	}
}
