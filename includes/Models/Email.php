<?php
/**
 * Email model.
 *
 * @since 2.1.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Email.
 *
 * Log row for every email the plugin sends (instant, campaign, automation).
 *
 * @since 2.1.0
 *
 * @property int    $id ID of the email log.
 * @property int    $campaign_id Related campaign ID (0 for instant sends).
 * @property int    $automation_id Related automation ID (0 for instant sends).
 * @property int    $contact_id Related contact ID when the recipient is a known contact.
 * @property string $recipient The "to" address(es).
 * @property string $subject Email subject.
 * @property string $body Email body (HTML).
 * @property array  $headers Email headers.
 * @property array  $attachments Attachment file names.
 * @property string $status Delivery status (queued|sending|sent|failed|opened|clicked).
 * @property int    $opens Number of recorded opens.
 * @property int    $clicks Number of recorded clicks.
 * @property string $error Failure message when the send failed.
 * @property string $token Non-guessable token used by the tracking endpoints.
 * @property string $sent_at When the email was sent.
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 */
class Email extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_emails';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'email';

	/**
	 * Meta type.
	 *
	 * @var string
	 */
	protected $meta_type = 'sende_email';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'            => null,
		'campaign_id'   => 0,
		'automation_id' => 0,
		'contact_id'    => 0,
		'recipient'     => '',
		'subject'       => '',
		'body'          => '',
		'headers'       => null,
		'attachments'   => null,
		'status'        => 'queued',
		'opens'         => 0,
		'clicks'        => 0,
		'error'         => '',
		'token'         => '',
		'sent_at'       => null,
		'created_at'    => null,
		'updated_at'    => null,
	);

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected $casts = array(
		'id'            => 'int',
		'campaign_id'   => 'int',
		'automation_id' => 'int',
		'contact_id'    => 'int',
		'headers'       => 'json',
		'attachments'   => 'json',
		'opens'         => 'int',
		'clicks'        => 'int',
		'sent_at'       => 'datetime',
		'created_at'    => 'datetime',
		'updated_at'    => 'datetime',
	);

	/**
	 * Aliases.
	 *
	 * @var array
	 */
	protected $aliases = array(
		'to' => 'recipient',
	);

	/**
	 * Searchable columns.
	 *
	 * @var array
	 */
	protected $searchable = array( 'recipient', 'subject' );

	/**
	 * Transitionable attributes.
	 *
	 * @var array
	 */
	protected $transitionable = array( 'status' );

	/**
	 * Allowed statuses.
	 *
	 * @since 2.1.0
	 * @return array
	 */
	public static function get_statuses() {
		return array(
			'queued'  => __( 'Queued', 'send-emails' ),
			'sending' => __( 'Sending', 'send-emails' ),
			'sent'    => __( 'Sent', 'send-emails' ),
			'failed'  => __( 'Failed', 'send-emails' ),
			'opened'  => __( 'Opened', 'send-emails' ),
			'clicked' => __( 'Clicked', 'send-emails' ),
		);
	}

	/**
	 * Validate before save.
	 *
	 * @since 2.1.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		if ( empty( $this->attributes['recipient'] ) ) {
			return new \WP_Error( 'missing_recipient', __( 'A recipient is required.', 'send-emails' ) );
		}

		if ( ! array_key_exists( $this->attributes['status'], self::get_statuses() ) ) {
			$this->attributes['status'] = 'queued';
		}

		if ( empty( $this->attributes['token'] ) ) {
			$this->attributes['token'] = wp_generate_password( 32, false, false );
		}

		return true;
	}

	/**
	 * Find an email log by its tracking token.
	 *
	 * @param string $token Tracking token.
	 *
	 * @since 2.1.0
	 * @return static|null
	 */
	public static function find_by_token( $token ) {
		$token = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $token );
		if ( empty( $token ) ) {
			return null;
		}

		$results = static::results(
			array(
				'token'    => $token,
				'per_page' => 1,
			)
		);

		return empty( $results ) ? null : $results[0];
	}

	/**
	 * Record an open on the log row.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function record_open() {
		$this->opens = $this->opens + 1;
		if ( 'sent' === $this->status ) {
			$this->status = 'opened';
		}
		$this->save();
	}

	/**
	 * Record a click on the log row. A click implies an open.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function record_click() {
		$this->clicks = $this->clicks + 1;
		if ( in_array( $this->status, array( 'sent', 'opened' ), true ) ) {
			$this->status = 'clicked';
		}
		$this->save();
	}
}
