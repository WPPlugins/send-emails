<?php
/**
 * Campaign model.
 *
 * @since 2.2.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Campaign.
 *
 * One-time bulk send to contacts, tags or all subscribers. Delivery state
 * per recipient lives in the sende_emails log (campaign_id); the campaign
 * row only tracks the definition and the overall status.
 *
 * @since 2.2.0
 *
 * @property int    $id ID of the campaign.
 * @property string $name Internal campaign name.
 * @property string $subject Email subject (supports merge tags).
 * @property string $body Email body HTML (supports merge tags).
 * @property array  $recipients Recipient query: type all|tags|contacts (+ tag_ids/contact_ids).
 * @property string $status Campaign status (draft|scheduled|sending|sent|paused).
 * @property string $scheduled_at When a scheduled campaign starts sending.
 * @property string $sent_at When the campaign finished sending.
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 */
class Campaign extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_campaigns';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'campaign';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'           => null,
		'name'         => '',
		'subject'      => '',
		'body'         => '',
		'recipients'   => null,
		'status'       => 'draft',
		'scheduled_at' => null,
		'sent_at'      => null,
		'created_at'   => null,
		'updated_at'   => null,
	);

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected $casts = array(
		'id'           => 'int',
		'recipients'   => 'json',
		'scheduled_at' => 'datetime',
		'sent_at'      => 'datetime',
		'created_at'   => 'datetime',
		'updated_at'   => 'datetime',
	);

	/**
	 * Searchable columns.
	 *
	 * @var array
	 */
	protected $searchable = array( 'name', 'subject' );

	/**
	 * Transitionable attributes.
	 *
	 * @var array
	 */
	protected $transitionable = array( 'status' );

	/**
	 * Allowed statuses.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_statuses() {
		return array(
			'draft'     => __( 'Draft', 'send-emails' ),
			'scheduled' => __( 'Scheduled', 'send-emails' ),
			'sending'   => __( 'Sending', 'send-emails' ),
			'sent'      => __( 'Sent', 'send-emails' ),
			'paused'    => __( 'Paused', 'send-emails' ),
		);
	}

	/**
	 * Validate before save.
	 *
	 * @since 2.2.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		if ( empty( $this->attributes['name'] ) ) {
			return new \WP_Error( 'missing_name', __( 'A campaign name is required.', 'send-emails' ) );
		}

		if ( ! array_key_exists( $this->attributes['status'], self::get_statuses() ) ) {
			$this->attributes['status'] = 'draft';
		}

		return true;
	}

	/**
	 * Get the normalized recipient query.
	 *
	 * @since 2.2.0
	 * @return array { type: all|tags|contacts, tag_ids: int[], contact_ids: int[] }
	 */
	public function get_recipient_query() {
		$recipients = (array) $this->recipients;

		return array(
			'type'        => isset( $recipients['type'] ) && in_array( $recipients['type'], array( 'all', 'tags', 'contacts' ), true ) ? $recipients['type'] : 'all',
			'tag_ids'     => isset( $recipients['tag_ids'] ) ? wp_parse_id_list( $recipients['tag_ids'] ) : array(),
			'contact_ids' => isset( $recipients['contact_ids'] ) ? wp_parse_id_list( $recipients['contact_ids'] ) : array(),
			'purchased'   => isset( $recipients['purchased'] ) && in_array( $recipients['purchased'], array( 'yes', 'no' ), true ) ? $recipients['purchased'] : '',
		);
	}

	/**
	 * Whether the campaign can be edited.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public function is_editable() {
		return in_array( $this->status, array( 'draft', 'scheduled', 'paused' ), true );
	}
}
