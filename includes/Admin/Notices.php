<?php

namespace SendEmails\Admin;

use SendEmails\Installer;
use SendEmails\Models\Email;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notices class.
 *
 * Single home for every Send Emails admin notice:
 *
 * 1. Promotional / announcement notices (date window, "Remind Me Later",
 *    "Dismiss (Never Show Again)", hidden while Pro is active when asked).
 * 2. Flash notices queued with `send_emails()->flash_notice()` and shown once
 *    on the next admin page load.
 * 3. System notices (the v1.x contact migration progress).
 *
 * Promotional notice array structure:
 * - id (required)          : Unique identifier for the notice
 * - type (optional)        : Notice type (promotional, info, warning, error)
 * - title (optional)       : Notice title/headline
 * - description (optional) : Notice description/message (basic HTML allowed)
 * - button_text (optional) : Primary button text
 * - button_url (optional)  : Primary button URL
 * - start_date (optional)  : Start date in Y-m-d format (site timezone)
 * - end_date (optional)    : End date in Y-m-d format, inclusive (site timezone)
 * - remind_days (optional) : Days "Remind Me Later" snoozes for (default: 2)
 * - hide_if_pro (optional) : Hide the notice while Send Emails Pro is active (default: false)
 * - plugin_only (optional) : Show the notice on Send Emails screens only (default: false)
 * - unlocked (optional)    : Extra condition; false keeps the notice hidden (default: true)
 * - remind_text (optional) : "Remind Me Later" button label
 * - dismiss_text (optional): "Dismiss (Never Show Again)" button label
 * - done_on_click (optional): Dismiss the notice for good when its button is clicked (default: false)
 *
 * Ported from AI Content Writer's Admin\Notices. Difference: the notice JS
 * and CSS are printed inline only on requests that actually render a
 * promotional notice, so normal admin pages load nothing extra.
 *
 * @since 2.7.0
 * @package SendEmails\Admin
 */
class Notices {

	/**
	 * Notice option name prefix.
	 *
	 * @var string
	 */
	const OPTION_PREFIX = 'sende_notice_';

	/**
	 * Flash notices option.
	 *
	 * @var string
	 */
	const FLASH_OPTION = 'sende_flash_notices';

	/**
	 * Option set once a campaign was delivered to enough people to ask for a review.
	 *
	 * @since 2.9.5
	 * @var string
	 */
	const REVIEW_OPTION = 'sende_review_unlocked';

	/**
	 * Delivered emails a campaign needs before a review is asked for.
	 *
	 * @since 2.9.5
	 * @var int
	 */
	const REVIEW_MIN_DELIVERED = 10;

	/**
	 * Whether a promotional notice was rendered on this request.
	 *
	 * @var bool
	 */
	protected $rendered = false;

	/**
	 * Constructor.
	 *
	 * @since 2.7.0
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'display_system_notices' ), 5 );
		add_action( 'admin_notices', array( $this, 'display_notices' ) );
		add_action( 'admin_notices', array( $this, 'display_flash_notices' ), 12 );
		add_action( 'admin_footer', array( $this, 'print_assets' ) );
		add_action( 'admin_init', array( $this, 'maybe_cleanup_notices' ) );
		add_action( 'wp_ajax_sende_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
		add_action( 'wp_ajax_sende_remind_later_notice', array( $this, 'ajax_remind_later_notice' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Promotional / announcement notices.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Get all available promotional notices.
	 *
	 * @since 2.7.0
	 * @return array Array of notices.
	 */
	public function get_notices() {
		$notices = array(
			array(
				'id'          => 'christmas_new_year_sale_2026',
				'type'        => 'promotional',
				'title'       => __( '🎄 Christmas & New Year Sale: 60% OFF every Pro plugin with code XMAS60, until January 3', 'send-emails' ),
				'description' => __( 'Upgrade to <strong>Send Emails Pro</strong> for SMTP, Amazon SES, SendGrid, Mailgun and Postmark sending, bounce handling, saved segments, A/B testing and more. Use code <strong>XMAS60</strong> at checkout. It works for every BeautifulPlugins Pro plugin.', 'send-emails' ),
				'button_text' => __( 'Get Pro with 60% OFF', 'send-emails' ),
				'button_url'  => 'https://beautifulplugins.com/plugins/send-emails-pro/?utm_source=plugin&utm_medium=notice&utm_campaign=christmas-new-year-sale&discount=XMAS60',
				'start_date'  => '2026-12-23',
				'end_date'    => '2027-01-03',
				'remind_days' => 2,
				'hide_if_pro' => true,
			),
			array(
				'id'            => 'review_request',
				'type'          => 'review',
				'title'         => __( 'Enjoying Send Emails?', 'send-emails' ),
				'description'   => __( 'Your campaigns are reaching people. Would you share your experience on WordPress.org? It helps other site owners choose, and it helps us decide what to improve.', 'send-emails' ),
				'button_text'   => __( 'Rate Send Emails', 'send-emails' ),
				'button_url'    => 'https://wordpress.org/support/plugin/send-emails/reviews/#new-post',
				'remind_text'   => __( 'Later', 'send-emails' ),
				'dismiss_text'  => __( 'Never', 'send-emails' ),
				'remind_days'   => 14,
				'plugin_only'   => true,
				'done_on_click' => true,
				'unlocked'      => self::is_review_unlocked(),
			),
		);

		/**
		 * Filter the available promotional/announcement notices.
		 *
		 * @param array $notices Available notices.
		 *
		 * @since 2.7.0
		 */
		return (array) apply_filters( 'sende_admin_notices', $notices );
	}

	/**
	 * Remember that a campaign reached enough people to ask for a review.
	 *
	 * @param \SendEmails\Models\Campaign $campaign The campaign that finished sending.
	 *
	 * @since 2.9.5
	 * @return void
	 */
	public static function maybe_unlock_review_request( $campaign ) {
		if ( get_option( self::REVIEW_OPTION ) ) {
			return;
		}

		$delivered = Email::count(
			array(
				'campaign_id' => (int) $campaign->id,
				'status'      => array( 'sent', 'opened', 'clicked' ),
			)
		);

		if ( $delivered >= self::REVIEW_MIN_DELIVERED ) {
			update_option( self::REVIEW_OPTION, time(), false );
		}
	}

	/**
	 * Whether a review may be asked for: a campaign succeeded and the plugin
	 * has been in use for at least a week.
	 *
	 * @since 2.9.5
	 * @return bool
	 */
	public static function is_review_unlocked() {
		$installed_at = (int) get_option( 'sende_installed_at', 0 );

		return $installed_at && time() - $installed_at >= WEEK_IN_SECONDS && get_option( self::REVIEW_OPTION );
	}

	/**
	 * Check if a notice should be displayed.
	 *
	 * @param array $notice Notice data.
	 *
	 * @since 2.7.0
	 * @return bool
	 */
	public function should_display_notice( $notice ) {
		if ( empty( $notice['id'] ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		// Pro promotions are pointless once Pro is active.
		if ( ! empty( $notice['hide_if_pro'] ) && defined( 'SENDEMAILS_PRO_VERSION' ) ) {
			return false;
		}

		if ( isset( $notice['unlocked'] ) && ! $notice['unlocked'] ) {
			return false;
		}

		if ( ! empty( $notice['plugin_only'] ) ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || ! in_array( $screen->id, Admin::get_screen_ids(), true ) ) {
				return false;
			}
		}

		// Dismissed permanently.
		if ( get_option( self::OPTION_PREFIX . $notice['id'] . '_dismissed', false ) ) {
			return false;
		}

		// Snoozed.
		$reminded_until = (int) get_option( self::OPTION_PREFIX . $notice['id'] . '_reminded_until', 0 );
		if ( $reminded_until && time() < $reminded_until ) {
			return false;
		}

		// Date window, evaluated in the site's timezone.
		$now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

		if ( ! empty( $notice['start_date'] ) && $now < strtotime( $notice['start_date'] . ' 00:00:00' ) ) {
			return false;
		}

		if ( ! empty( $notice['end_date'] ) && $now > strtotime( $notice['end_date'] . ' 23:59:59' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Display promotional notices.
	 *
	 * A review request never shows next to another notice.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function display_notices() {
		$notices = array_filter( $this->get_notices(), array( $this, 'should_display_notice' ) );

		foreach ( $notices as $notice ) {
			if ( count( $notices ) > 1 && isset( $notice['type'] ) && 'review' === $notice['type'] ) {
				continue;
			}
			$this->render_notice( $notice );
		}
	}

	/**
	 * Render a promotional notice.
	 *
	 * @param array $notice Notice data.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function render_notice( $notice ) {
		$this->rendered = true;

		$notice_id   = $notice['id'];
		$notice_type = isset( $notice['type'] ) ? sanitize_html_class( $notice['type'] ) : 'info';
		$title       = isset( $notice['title'] ) ? $notice['title'] : '';
		$description = isset( $notice['description'] ) ? $notice['description'] : '';
		$button_text = isset( $notice['button_text'] ) ? $notice['button_text'] : __( 'Learn More', 'send-emails' );
		$button_url  = isset( $notice['button_url'] ) ? $notice['button_url'] : '';
		$remind_text = isset( $notice['remind_text'] ) ? $notice['remind_text'] : __( 'Remind Me Later', 'send-emails' );
		$dismiss_txt = isset( $notice['dismiss_text'] ) ? $notice['dismiss_text'] : __( 'Dismiss (Never Show Again)', 'send-emails' );
		$button_css  = 'button button-primary sende-notice-button' . ( empty( $notice['done_on_click'] ) ? '' : ' sende-notice-done' );
		?>
		<div class="notice notice-info is-dismissible sende-admin-notice sende-notice-<?php echo esc_attr( $notice_type ); ?>" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
			<div class="sende-notice-content">
				<?php if ( ! empty( $title ) ) : ?>
					<h3 class="sende-notice-title"><?php echo wp_kses_post( $title ); ?></h3>
				<?php endif; ?>

				<?php if ( ! empty( $description ) ) : ?>
					<p class="sende-notice-description"><?php echo wp_kses_post( $description ); ?></p>
				<?php endif; ?>

				<div class="sende-notice-actions">
					<?php if ( ! empty( $button_url ) ) : ?>
						<a href="<?php echo esc_url( $button_url ); ?>" class="<?php echo esc_attr( $button_css ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html( $button_text ); ?>
						</a>
					<?php endif; ?>

					<button type="button" class="button sende-notice-remind-later" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
						<?php echo esc_html( $remind_text ); ?>
					</button>

					<button type="button" class="button sende-notice-dismiss" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
						<?php echo esc_html( $dismiss_txt ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Print the notice script and styles, only when a promotional notice
	 * was rendered on this request.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function print_assets() {
		if ( ! $this->rendered ) {
			return;
		}

		printf( '<style id="sende-notices-css">%s</style>', $this->get_notice_styles() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static CSS.

		$config = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'sende_notices_nonce' ),
		);

		wp_print_inline_script_tag( 'window.sendeNotices = ' . wp_json_encode( $config ) . ';' . $this->get_notice_script(), array( 'id' => 'sende-notices-js' ) );
	}

	/**
	 * Notice styles.
	 *
	 * @since 2.7.0
	 * @return string
	 */
	public function get_notice_styles() {
		return '
			.sende-admin-notice {
				border-left-color: #3858e9;
				padding-top: 0.8rem !important;
				padding-bottom: 0.8rem !important;
			}
			.sende-admin-notice .sende-notice-title {
				margin: 0 0 10px 0;
			}
			.sende-admin-notice .sende-notice-description {
				margin: 0 0 15px 0;
			}
			.sende-admin-notice .sende-notice-actions {
				display: flex;
				gap: 10px;
				flex-wrap: wrap;
			}
			.sende-notice-promotional {
				border-left-color: #d63638;
			}
			.sende-notice-promotional .sende-notice-title {
				color: #d63638;
			}
		';
	}

	/**
	 * Notice script (vanilla JS, no jQuery or browser dialogs).
	 *
	 * "Remind Me Later" and the core "×" snooze the notice; "Dismiss (Never
	 * Show Again)" hides it for good. The notice is removed on success.
	 *
	 * @since 2.7.0
	 * @return string
	 */
	public function get_notice_script() {
		return <<<'JS'
( function () {
	function send( action, id ) {
		var body = new window.FormData();
		body.append( 'action', action );
		body.append( 'nonce', window.sendeNotices.nonce );
		body.append( 'notice_id', id );
		return window.fetch( window.sendeNotices.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) { return response.json(); } );
	}
	document.addEventListener( 'click', function ( event ) {
		// The link still opens in its new tab; the notice is done.
		var done = event.target.closest( '.sende-admin-notice .sende-notice-done' );
		if ( done ) {
			var finished = done.closest( '.sende-admin-notice' );
			send( 'sende_dismiss_notice', finished.getAttribute( 'data-notice-id' ) ).then( function () { finished.remove(); } );
			return;
		}
		var button = event.target.closest( '.sende-notice-dismiss, .sende-notice-remind-later, .sende-admin-notice .notice-dismiss' );
		if ( ! button ) {
			return;
		}
		var notice = button.closest( '.sende-admin-notice' );
		if ( ! notice ) {
			return;
		}
		var id = notice.getAttribute( 'data-notice-id' );
		var action = button.classList.contains( 'sende-notice-dismiss' ) ? 'sende_dismiss_notice' : 'sende_remind_later_notice';
		// Core already hides the notice for its own "×" button.
		if ( button.classList.contains( 'notice-dismiss' ) ) {
			send( action, id );
			return;
		}
		event.preventDefault();
		button.disabled = true;
		send( action, id ).then( function ( result ) {
			if ( result && result.success ) {
				notice.remove();
			} else {
				button.disabled = false;
			}
		} ).catch( function () {
			button.disabled = false;
		} );
	} );
} )();
JS;
	}

	/**
	 * Cleanup notice options of notices that no longer exist.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function maybe_cleanup_notices() {
		if ( false !== get_transient( 'sende_notices_last_cleanup' ) ) {
			return;
		}

		/**
		 * Filter how often stale notice options are cleaned up.
		 *
		 * @param int $interval Seconds. Default 30 days.
		 *
		 * @since 2.7.0
		 */
		$interval = (int) apply_filters( 'sende_notices_cleanup_interval', 30 * DAY_IN_SECONDS );

		global $wpdb;
		$options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( self::OPTION_PREFIX ) . '%'
			)
		);

		if ( is_array( $options ) && ! empty( $options ) ) {
			$active_ids = wp_list_pluck( $this->get_notices(), 'id' );

			foreach ( $options as $option_name ) {
				$notice_id = preg_replace( '/_(dismissed|reminded_until)$/', '', substr( $option_name, strlen( self::OPTION_PREFIX ) ) );

				if ( ! in_array( $notice_id, $active_ids, true ) ) {
					delete_option( $option_name );
				}
			}
		}

		set_transient( 'sende_notices_last_cleanup', time(), $interval );
	}

	/**
	 * AJAX: dismiss a notice permanently.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function ajax_dismiss_notice() {
		$notice_id = $this->verify_ajax_request();

		update_option( self::OPTION_PREFIX . $notice_id . '_dismissed', true, false );
		delete_option( self::OPTION_PREFIX . $notice_id . '_reminded_until' );

		wp_send_json_success( array( 'message' => __( 'Notice dismissed successfully.', 'send-emails' ) ) );
	}

	/**
	 * AJAX: snooze a notice for its `remind_days`.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function ajax_remind_later_notice() {
		$notice_id = $this->verify_ajax_request();

		$remind_days = 2;
		foreach ( $this->get_notices() as $notice ) {
			if ( isset( $notice['id'] ) && $notice['id'] === $notice_id && isset( $notice['remind_days'] ) ) {
				$remind_days = max( 1, absint( $notice['remind_days'] ) );
				break;
			}
		}

		update_option( self::OPTION_PREFIX . $notice_id . '_reminded_until', time() + ( $remind_days * DAY_IN_SECONDS ), false );

		wp_send_json_success( array( 'message' => __( 'You will be reminded later.', 'send-emails' ) ) );
	}

	/**
	 * Verify nonce + capability and return a known notice ID (exits on failure).
	 *
	 * @since 2.7.0
	 * @return string
	 */
	protected function verify_ajax_request() {
		check_ajax_referer( 'sende_notices_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'send-emails' ) ), 403 );
		}

		$notice_id = isset( $_POST['notice_id'] ) ? sanitize_key( wp_unslash( $_POST['notice_id'] ) ) : '';

		// Only registered notices: never let the request write arbitrary options.
		if ( '' === $notice_id || ! in_array( $notice_id, wp_list_pluck( $this->get_notices(), 'id' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid notice ID.', 'send-emails' ) ), 400 );
		}

		return $notice_id;
	}

	/*
	|--------------------------------------------------------------------------
	| Flash notices.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Queue a flash notice for the next admin page load.
	 *
	 * @param string $notice      Notice message.
	 * @param string $type        "info", "warning", "error" or "success" (default).
	 * @param bool   $dismissible Whether the notice is dismissible.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function add_flash( $notice = '', $type = 'success', $dismissible = true ) {
		$notices   = (array) get_option( self::FLASH_OPTION, array() );
		$notices[] = array(
			'notice'      => wp_kses_post( $notice ),
			'type'        => in_array( $type, array( 'info', 'warning', 'error', 'success' ), true ) ? $type : 'success',
			'dismissible' => $dismissible ? 'is-dismissible' : '',
		);

		update_option( self::FLASH_OPTION, $notices, false );
	}

	/**
	 * Display queued flash notices once, then clear them.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function display_flash_notices() {
		$notices = (array) get_option( self::FLASH_OPTION, array() );
		if ( empty( $notices ) ) {
			return;
		}

		foreach ( $notices as $notice ) {
			printf(
				'<div class="notice notice-%1$s %2$s"><p>%3$s</p></div>',
				esc_attr( isset( $notice['type'] ) ? $notice['type'] : 'success' ),
				esc_attr( isset( $notice['dismissible'] ) ? $notice['dismissible'] : '' ),
				wp_kses_post( isset( $notice['notice'] ) ? $notice['notice'] : '' )
			);
		}

		delete_option( self::FLASH_OPTION );
	}

	/*
	|--------------------------------------------------------------------------
	| System notices.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Show the background migration progress while it runs.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public function display_system_notices() {
		if ( current_user_can( 'manage_options' ) && Installer::is_migrating() ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Send Emails is migrating your contacts to the new storage in the background. Everything keeps working while this runs.', 'send-emails' ) . '</p></div>';
		}
	}
}
