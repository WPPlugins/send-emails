<?php
/**
 * Automation run model.
 *
 * @since 2.4.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class AutomationRun.
 *
 * One contact's journey through an automation: which step it is on, when
 * a delayed step resumes, and how it ended.
 *
 * @since 2.4.0
 *
 * @property int    $id ID of the run.
 * @property int    $automation_id The automation.
 * @property int    $contact_id The contact.
 * @property int    $current_step Index of the next step to execute.
 * @property string $status Run status (running|waiting|completed|failed|exited|cancelled).
 * @property string $error Failure reason when status is failed.
 * @property string $next_run_at When a waiting run resumes.
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 */
class AutomationRun extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_automation_runs';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'automation_run';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'            => null,
		'automation_id' => 0,
		'contact_id'    => 0,
		'current_step'  => 0,
		'status'        => 'running',
		'error'         => '',
		'next_run_at'   => null,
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
		'automation_id' => 'int',
		'contact_id'    => 'int',
		'current_step'  => 'int',
		'next_run_at'   => 'datetime',
		'created_at'    => 'datetime',
		'updated_at'    => 'datetime',
	);

	/**
	 * Transitionable attributes.
	 *
	 * @var array
	 */
	protected $transitionable = array( 'status' );

	/**
	 * Allowed statuses.
	 *
	 * @since 2.4.0
	 * @return array
	 */
	public static function get_statuses() {
		return array(
			'running'   => __( 'Running', 'send-emails' ),
			'waiting'   => __( 'Waiting', 'send-emails' ),
			'completed' => __( 'Completed', 'send-emails' ),
			'failed'    => __( 'Failed', 'send-emails' ),
			'exited'    => __( 'Exited', 'send-emails' ),
			'cancelled' => __( 'Cancelled', 'send-emails' ),
		);
	}
}
