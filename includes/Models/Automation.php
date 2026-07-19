<?php
/**
 * Automation model.
 *
 * @since 2.4.0
 * @package SendEmails\Models
 */

namespace SendEmails\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Class Automation.
 *
 * A simple linear automation: one trigger → optional conditions → steps.
 *
 * @since 2.4.0
 *
 * @property int    $id ID of the automation.
 * @property string $name Automation name.
 * @property string $trigger_type Trigger ID (form_submitted|tag_added|contact_created|contact_subscribed|user_registered).
 * @property string $trigger Alias of $trigger_type ("trigger" is a MySQL reserved word).
 * @property array  $definition Definition: { trigger_config, conditions[], steps[] }.
 * @property string $status Status (active|inactive).
 * @property string $created_at Created date.
 * @property string $updated_at Updated date.
 */
class Automation extends Model {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	protected $table = 'sende_automations';

	/**
	 * Object type.
	 *
	 * @var string
	 */
	protected $object_type = 'automation';

	/**
	 * Columns with defaults.
	 *
	 * @var array
	 */
	protected $columns = array(
		'id'           => null,
		'name'         => '',
		'trigger_type' => '',
		'definition'   => null,
		'status'       => 'inactive',
		'created_at'   => null,
		'updated_at'   => null,
	);

	/**
	 * Aliases ("trigger" is a MySQL reserved word, the column is trigger_type).
	 *
	 * @var array
	 */
	protected $aliases = array(
		'trigger' => 'trigger_type',
	);

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected $casts = array(
		'id'         => 'int',
		'definition' => 'json',
		'created_at' => 'datetime',
		'updated_at' => 'datetime',
	);

	/**
	 * Searchable columns.
	 *
	 * @var array
	 */
	protected $searchable = array( 'name' );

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
			'active'   => __( 'Active', 'send-emails' ),
			'inactive' => __( 'Inactive', 'send-emails' ),
		);
	}

	/**
	 * Validate before save.
	 *
	 * @since 2.4.0
	 * @return true|\WP_Error
	 */
	protected function validate() {
		if ( empty( $this->attributes['name'] ) ) {
			return new \WP_Error( 'missing_name', __( 'An automation name is required.', 'send-emails' ) );
		}

		if ( ! array_key_exists( $this->attributes['status'], self::get_statuses() ) ) {
			$this->attributes['status'] = 'inactive';
		}

		return true;
	}

	/**
	 * Get the normalized definition.
	 *
	 * @since 2.4.0
	 * @return array { trigger_config: array, conditions: array[], steps: array[] }
	 */
	public function get_definition() {
		$definition = (array) $this->definition;

		return array(
			'trigger_config' => isset( $definition['trigger_config'] ) ? (array) $definition['trigger_config'] : array(),
			'conditions'     => isset( $definition['conditions'] ) ? array_values( (array) $definition['conditions'] ) : array(),
			'steps'          => isset( $definition['steps'] ) ? array_values( (array) $definition['steps'] ) : array(),
		);
	}
}
