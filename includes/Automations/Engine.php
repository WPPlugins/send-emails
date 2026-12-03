<?php
/**
 * Automations engine.
 *
 * @since 2.4.0
 * @package SendEmails\Automations
 */

namespace SendEmails\Automations;

use SendEmails\Emails\Mailer;
use SendEmails\Emails\MergeTags;
use SendEmails\Models\Automation;
use SendEmails\Models\AutomationRun;
use SendEmails\Models\Contact;

defined( 'ABSPATH' ) || exit;

/**
 * Class Engine.
 *
 * Listens to trigger hooks (mostly the Model layer's lifecycle/transition
 * hooks), evaluates conditions, then executes the automation's steps
 * linearly. "Wait" steps park the run (status waiting, indexed
 * next_run_at) and resume via a WP-Cron single event, with an
 * admin-request fallback sweeper for broken-cron hosts.
 *
 * @since 2.4.0
 */
class Engine {

	/**
	 * Cron hook that resumes one waiting run.
	 *
	 * @since 2.4.0
	 */
	const RESUME_HOOK = 'sende_automation_resume';

	/**
	 * Constructor.
	 *
	 * @since 2.4.0
	 */
	public function __construct() {
		// Trigger hooks.
		add_action( 'sende_form_submitted', array( $this, 'on_form_submitted' ), 10, 4 );
		add_action( 'sende_contact_tag_added', array( $this, 'on_tag_added' ), 10, 2 );
		add_action( 'sende_inserted_contact', array( $this, 'on_contact_created' ) );
		add_action( 'sende_contact_status_subscribed', array( $this, 'on_contact_subscribed' ) );
		add_action( 'user_register', array( $this, 'on_user_registered' ) );
		add_action( 'sende_purchase', array( $this, 'on_purchase' ), 10, 2 );

		// Delayed-step resume.
		add_action( self::RESUME_HOOK, array( $this, 'resume_run' ) );
		add_action( 'admin_init', array( $this, 'sweep_due_runs' ) );

		// Generic trigger firing for add-ons: custom triggers registered via
		// the sende_automation_triggers filter fire through this action.
		add_action( 'sende_fire_automation_trigger', array( $this, 'fire_custom' ), 10, 3 );
	}

	/**
	 * Fire a custom (add-on registered) trigger.
	 *
	 * @param string                          $trigger Trigger ID.
	 * @param \SendEmails\Models\Contact|null $contact The contact.
	 * @param array                           $context Trigger context.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function fire_custom( $trigger, $contact, $context = array() ) {
		$this->fire( sanitize_key( $trigger ), $contact, (array) $context );
	}

	/**
	 * The available triggers.
	 *
	 * @since 2.4.0
	 * @return array id => label
	 */
	public static function get_triggers() {
		/**
		 * Filter the available automation triggers.
		 *
		 * @param array $triggers Map of trigger ID => label.
		 *
		 * @since 2.4.0
		 */
		return apply_filters(
			'sende_automation_triggers',
			array(
				'form_submitted'     => __( 'Form submitted', 'send-emails' ),
				'tag_added'          => __( 'Tag added to contact', 'send-emails' ),
				'contact_created'    => __( 'Contact created', 'send-emails' ),
				'contact_subscribed' => __( 'Contact subscribed', 'send-emails' ),
				'user_registered'    => __( 'User registered', 'send-emails' ),
				'order_placed'       => __( 'Order placed (Woo/EDD)', 'send-emails' ),
				'first_purchase'     => __( 'First purchase (Woo/EDD)', 'send-emails' ),
				'product_purchased'  => __( 'Specific product purchased (Woo/EDD)', 'send-emails' ),
			)
		);
	}

	/**
	 * The available step (action) types.
	 *
	 * @since 2.4.0
	 * @return array id => label
	 */
	public static function get_step_types() {
		/**
		 * Filter the available automation step types.
		 *
		 * Add-ons registering a step here also register its builder block with
		 * the `sende.admin.automationBlocks` JS filter and execute it through
		 * the `sende_automation_execute_step` filter.
		 *
		 * @param array $steps Map of step ID => label.
		 *
		 * @since 2.9.0
		 */
		return apply_filters(
			'sende_automation_step_types',
			array(
				'send_email'   => __( 'Send email', 'send-emails' ),
				'notify'       => __( 'Notify team', 'send-emails' ),
				'add_tag'      => __( 'Add tag', 'send-emails' ),
				'remove_tag'   => __( 'Remove tag', 'send-emails' ),
				'update_field' => __( 'Update contact field', 'send-emails' ),
				'wait'         => __( 'Wait', 'send-emails' ),
				'condition'    => __( 'Condition', 'send-emails' ),
			)
		);
	}

	/**
	 * The available condition types.
	 *
	 * @since 2.4.0
	 * @return array id => label
	 */
	public static function get_condition_types() {
		/**
		 * Filter the available condition types. Custom types are evaluated
		 * through the `sende_automation_condition_matches` filter.
		 *
		 * @param array $conditions Map of condition ID => label.
		 *
		 * @since 2.9.0
		 */
		return apply_filters(
			'sende_automation_condition_types',
			array(
				'has_tag'      => __( 'Has tag', 'send-emails' ),
				'not_has_tag'  => __( 'Does not have tag', 'send-emails' ),
				'field_equals' => __( 'Field equals', 'send-emails' ),
				'status_is'    => __( 'Subscription status is', 'send-emails' ),
			)
		);
	}

	/*
	|--------------------------------------------------------------------------
	| Trigger handlers.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Form submission trigger.
	 *
	 * @param Contact $contact The contact.
	 * @param array   $data Submitted data.
	 * @param string  $integration Integration ID.
	 * @param string  $form_id Form identifier.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function on_form_submitted( $contact, $data, $integration, $form_id ) {
		$this->fire( 'form_submitted', $contact, compact( 'integration', 'form_id' ) );
	}

	/**
	 * Tag-added trigger.
	 *
	 * @param Contact $contact The contact.
	 * @param int     $tag_id The added tag ID.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function on_tag_added( $contact, $tag_id ) {
		$this->fire( 'tag_added', $contact, array( 'tag_id' => (int) $tag_id ) );
	}

	/**
	 * Contact-created trigger.
	 *
	 * @param Contact $contact The new contact.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function on_contact_created( $contact ) {
		$this->fire( 'contact_created', $contact );
	}

	/**
	 * Contact-subscribed trigger (status transition to "subscribed").
	 *
	 * @param Contact $contact The contact.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function on_contact_subscribed( $contact ) {
		$this->fire( 'contact_subscribed', $contact );
	}

	/**
	 * User-registered trigger: matches when a contact with that email exists
	 * (the WordPress integration creates one when enabled).
	 *
	 * @param int $user_id The new user ID.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function on_user_registered( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$contact = Contact::find_by_email( $user->user_email );
		if ( $contact ) {
			$this->fire( 'user_registered', $contact );
		}
	}

	/**
	 * Purchase trigger (fired by the WooCommerce/EDD integrations).
	 *
	 * @param Contact $contact The contact.
	 * @param array   $context Purchase context { source, total, product_ids, first }.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function on_purchase( $contact, $context ) {
		$this->fire( 'order_placed', $contact, $context );

		if ( ! empty( $context['first'] ) ) {
			$this->fire( 'first_purchase', $contact, $context );
		}

		if ( ! empty( $context['product_ids'] ) ) {
			$this->fire( 'product_purchased', $contact, $context );
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Core engine.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Start every active automation for the trigger whose config and
	 * conditions match.
	 *
	 * @param string  $trigger Trigger ID.
	 * @param Contact $contact The contact.
	 * @param array   $context Trigger context (tag_id, integration, …).
	 *
	 * @since 2.4.0
	 * @return void
	 */
	protected function fire( $trigger, $contact, $context = array() ) {
		if ( ! $contact instanceof Contact || ! $contact->exists() ) {
			return;
		}

		$automations = Automation::results(
			array(
				'trigger_type' => $trigger,
				'status'       => 'active',
				'per_page'     => -1,
			)
		);

		foreach ( $automations as $automation ) {
			$definition = $automation->get_definition();

			if ( ! $this->trigger_config_matches( $trigger, $definition['trigger_config'], $context ) ) {
				continue;
			}

			if ( ! $this->conditions_match( $definition['conditions'], $contact ) ) {
				continue;
			}

			$run = AutomationRun::insert(
				array(
					'automation_id' => $automation->id,
					'contact_id'    => $contact->get_id(),
					'status'        => 'running',
				)
			);

			if ( ! is_wp_error( $run ) ) {
				$this->process_run( $run );
			}
		}
	}

	/**
	 * Whether the trigger config matches the event context.
	 *
	 * @param string $trigger Trigger ID.
	 * @param array  $config Configured constraints.
	 * @param array  $context Event context.
	 *
	 * @since 2.4.0
	 * @return bool
	 */
	protected function trigger_config_matches( $trigger, $config, $context ) {
		if ( 'tag_added' === $trigger && ! empty( $config['tag_id'] ) ) {
			return (int) $config['tag_id'] === (int) ( isset( $context['tag_id'] ) ? $context['tag_id'] : 0 );
		}

		if ( 'form_submitted' === $trigger && ! empty( $config['integration'] ) ) {
			return $config['integration'] === ( isset( $context['integration'] ) ? $context['integration'] : '' );
		}

		if ( 'product_purchased' === $trigger && ! empty( $config['product_id'] ) ) {
			$product_ids = isset( $context['product_ids'] ) ? wp_parse_id_list( $context['product_ids'] ) : array();
			return in_array( (int) $config['product_id'], $product_ids, true );
		}

		return true;
	}

	/**
	 * Evaluate conditions against a contact.
	 *
	 * @param array   $conditions Condition list.
	 * @param Contact $contact The contact.
	 * @param string  $match "all" (AND, default) or "any" (OR).
	 *
	 * @since 2.4.0
	 * @since 2.9.0 Added the $match argument.
	 * @return bool
	 */
	protected function conditions_match( $conditions, Contact $contact, $match = 'all' ) {
		$conditions = array_filter( (array) $conditions, 'is_array' );
		if ( empty( $conditions ) ) {
			return true;
		}

		foreach ( $conditions as $condition ) {
			$passed = $this->condition_matches( $condition, $contact );

			if ( 'any' === $match && $passed ) {
				return true;
			}
			if ( 'any' !== $match && ! $passed ) {
				return false;
			}
		}

		return 'any' !== $match;
	}

	/**
	 * Evaluate one condition.
	 *
	 * @param array   $condition The condition.
	 * @param Contact $contact The contact.
	 *
	 * @since 2.9.0
	 * @return bool
	 */
	protected function condition_matches( $condition, Contact $contact ) {
		$type   = isset( $condition['type'] ) ? $condition['type'] : '';
		$tag_id = (int) ( isset( $condition['tag_id'] ) ? $condition['tag_id'] : 0 );

		switch ( $type ) {
			case 'has_tag':
				return in_array( $tag_id, $contact->get_tag_ids(), true );

			case 'not_has_tag':
				return ! in_array( $tag_id, $contact->get_tag_ids(), true );

			case 'field_equals':
				$field = isset( $condition['field'] ) ? sanitize_key( $condition['field'] ) : '';
				$value = isset( $condition['value'] ) ? (string) $condition['value'] : '';
				return $field && strtolower( (string) $contact->$field ) === strtolower( $value );

			case 'status_is':
				return $contact->status === ( isset( $condition['value'] ) ? $condition['value'] : '' );
		}

		/**
		 * Evaluate a custom (add-on registered) condition type.
		 *
		 * @param bool    $matches   Whether the condition matches. Default true.
		 * @param array   $condition The condition definition.
		 * @param Contact $contact   The contact.
		 *
		 * @since 2.9.0
		 */
		return (bool) apply_filters( 'sende_automation_condition_matches', true, $condition, $contact );
	}

	/**
	 * Execute a run's steps from its current position until it completes,
	 * fails or parks on a wait step.
	 *
	 * @param AutomationRun $run The run.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function process_run( AutomationRun $run ) {
		$automation = Automation::find( $run->automation_id );
		$contact    = Contact::find( $run->contact_id );

		if ( ! $automation || ! $contact ) {
			$run->status = 'cancelled';
			$run->save();
			return;
		}

		// Paused/deactivated automations stop their runs.
		if ( 'active' !== $automation->status ) {
			$run->status = 'cancelled';
			$run->save();
			return;
		}

		$steps = $automation->get_definition()['steps'];
		$index = $run->current_step;

		while ( $index < count( $steps ) ) {
			$step = (array) $steps[ $index ];
			$type = isset( $step['type'] ) ? $step['type'] : '';

			if ( 'wait' === $type ) {
				$seconds = $this->wait_seconds( $step );

				$run->current_step = $index + 1;
				$run->status       = 'waiting';
				$run->next_run_at  = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) + $seconds );
				$run->save();

				wp_schedule_single_event( time() + $seconds, self::RESUME_HOOK, array( $run->get_id() ) );
				return;
			}

			// Condition steps end the journey when the contact no longer matches.
			if ( 'condition' === $type ) {
				$match = isset( $step['match'] ) && 'any' === $step['match'] ? 'any' : 'all';
				if ( ! $this->conditions_match( isset( $step['conditions'] ) ? $step['conditions'] : array(), $contact, $match ) ) {
					$run->current_step = $index;
					$run->status       = 'exited';
					$run->save();

					/**
					 * Fires when a run leaves an automation at a condition step.
					 *
					 * @param AutomationRun $run The run.
					 * @param Contact       $contact The contact.
					 * @param int           $index The condition step position.
					 *
					 * @since 2.9.0
					 */
					do_action( 'sende_automation_run_exited', $run, $contact, $index );
					return;
				}

				++$index;
				$run->current_step = $index;
				continue;
			}

			$result = $this->execute_step( $step, $contact, $automation );

			if ( is_wp_error( $result ) ) {
				$run->current_step = $index;
				$run->status       = 'failed';
				$run->error        = $result->get_error_message();
				$run->save();
				return;
			}

			++$index;
			$run->current_step = $index;
		}

		$run->status = 'completed';
		$run->save();

		/**
		 * Fires when an automation run completes.
		 *
		 * @param AutomationRun $run The run.
		 * @param Contact       $contact The contact.
		 *
		 * @since 2.4.0
		 */
		do_action( 'sende_automation_run_completed', $run, $contact );
	}

	/**
	 * Execute one (non-wait) step.
	 *
	 * @param array      $step The step definition.
	 * @param Contact    $contact The contact.
	 * @param Automation $automation The automation (for the email log link).
	 *
	 * @since 2.4.0
	 * @return true|\WP_Error
	 */
	protected function execute_step( $step, Contact $contact, Automation $automation ) {
		switch ( isset( $step['type'] ) ? $step['type'] : '' ) {
			case 'send_email':
				// Every automation email goes through the Mailer so
				// logging + tracking work automatically.
				$result = Mailer::send(
					array(
						'to'            => $contact->email,
						'subject'       => MergeTags::parse( isset( $step['subject'] ) ? $step['subject'] : '', $contact ),
						'message'       => MergeTags::parse( isset( $step['body'] ) ? $step['body'] : '', $contact ),
						'automation_id' => $automation->id,
						'contact_id'    => $contact->get_id(),
					)
				);
				return is_wp_error( $result ) ? $result : true;

			case 'notify':
				// Internal notification about the contact (no contact_id: the
				// email goes to the team, not to the contact).
				$recipients = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', isset( $step['to'] ) ? (string) $step['to'] : '' ) ) ) );
				if ( empty( $recipients ) ) {
					$recipients = array( get_option( 'admin_email' ) );
				}
				$result = Mailer::send(
					array(
						'to'            => implode( ',', $recipients ),
						'subject'       => MergeTags::parse( isset( $step['subject'] ) ? $step['subject'] : '', $contact ),
						'message'       => MergeTags::parse( isset( $step['body'] ) ? $step['body'] : '', $contact ),
						'automation_id' => $automation->id,
					)
				);
				return is_wp_error( $result ) ? $result : true;

			case 'add_tag':
				if ( ! empty( $step['tag_id'] ) ) {
					$contact->set_tag_ids( array_merge( $contact->get_tag_ids(), array( (int) $step['tag_id'] ) ) );
				}
				return true;

			case 'remove_tag':
				if ( ! empty( $step['tag_id'] ) ) {
					$contact->set_tag_ids( array_diff( $contact->get_tag_ids(), array( (int) $step['tag_id'] ) ) );
				}
				return true;

			case 'update_field':
				$field = isset( $step['field'] ) ? sanitize_key( $step['field'] ) : '';
				$allowed = array_merge(
					array_keys( \SendEmails\Integrations\FormIntegration::get_mappable_fields() ),
					array( 'status', 'notes' )
				);
				if ( $field && 'email' !== $field && in_array( $field, $allowed, true ) ) {
					$contact->$field = sanitize_text_field( isset( $step['value'] ) ? $step['value'] : '' );
					$saved           = $contact->save();
					return is_wp_error( $saved ) ? $saved : true;
				}
				return true;

			default:
				/**
				 * Execute a custom (add-on registered) step. Unknown steps are
				 * skipped, not fatal.
				 *
				 * @param true|\WP_Error $result     Result. Default true.
				 * @param array          $step       The step definition.
				 * @param Contact        $contact    The contact.
				 * @param Automation     $automation The automation.
				 *
				 * @since 2.9.0
				 */
				return apply_filters( 'sende_automation_execute_step', true, $step, $contact, $automation );
		}
	}

	/**
	 * Convert a wait step to seconds (minimum one minute).
	 *
	 * @param array $step The wait step (amount + unit).
	 *
	 * @since 2.4.0
	 * @return int
	 */
	protected function wait_seconds( $step ) {
		$amount = max( 1, (int) ( isset( $step['amount'] ) ? $step['amount'] : 1 ) );
		$units  = array(
			'minutes' => MINUTE_IN_SECONDS,
			'hours'   => HOUR_IN_SECONDS,
			'days'    => DAY_IN_SECONDS,
		);
		$unit   = isset( $step['unit'], $units[ $step['unit'] ] ) ? $units[ $step['unit'] ] : HOUR_IN_SECONDS;

		return $amount * $unit;
	}

	/**
	 * Resume one waiting run (cron callback).
	 *
	 * @param int $run_id The run ID.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function resume_run( $run_id ) {
		$run = AutomationRun::find( (int) $run_id );

		if ( $run && 'waiting' === $run->status ) {
			$run->status = 'running';
			$run->save();
			$this->process_run( $run );
		}
	}

	/**
	 * Resume due waiting runs on admin requests as a WP-Cron fallback,
	 * mirroring the queue and migration fallbacks.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function sweep_due_runs() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( get_transient( 'sende_automation_sweep_lock' ) ) {
			return;
		}
		set_transient( 'sende_automation_sweep_lock', 1, MINUTE_IN_SECONDS );

		$due = AutomationRun::results(
			array(
				'status'   => 'waiting',
				'orderby'  => 'next_run_at',
				'order'    => 'ASC',
				'per_page' => 10,
			)
		);

		$now = current_time( 'mysql' );
		foreach ( $due as $run ) {
			if ( $run->next_run_at && $run->next_run_at <= $now ) {
				$this->resume_run( $run->get_id() );
			}
		}
	}
}
