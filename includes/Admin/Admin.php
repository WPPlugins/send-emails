<?php

namespace SendEmails\Admin;

use SendEmails\Admin\ListTables\ContactsTable;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The main admin class.
 *
 * @since 1.0.0
 * @package SendEmails/Admin
 */
class Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_filter( 'set-screen-option', array( $this, 'screen_option' ), 10, 3 );
		add_action( 'load-send-emails_page_sende-contacts', array( $this, 'handle_list_table_actions' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ), 99 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Add admin menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Send Emails', 'send-emails' ),
			__( 'Send Emails', 'send-emails' ),
			'manage_options',
			'send-emails',
			array( $this, 'admin_page' ),
			'dashicons-email-alt',
			30
		);
	}

	/**
	 * Set screen option.
	 *
	 * @param mixed  $status Screen option value. Default false.
	 * @param string $option Option name.
	 * @param mixed  $value New option value.
	 *
	 * @since 1.0.0
	 * @return mixed
	 */
	public function screen_option( $status, $option, $value ) {
		$options = apply_filters(
			'sende_set_screen_options',
			array(
				'sende_contacts_per_page',
			)
		);

		if ( in_array( $option, $options, true ) ) {
			return $value;
		}

		return $status;
	}

	/**
	 * Handle list table actions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_list_table_actions() {

		if ( ! current_user_can( 'manage_options' ) ) {
			send_emails()->flash_notice( esc_html__( 'You do not have permission to perform this action.', 'send-emails' ), 'error' );
			$redirect_url = remove_query_arg( array( 'action', 'action2', 'ids', '_wpnonce', '_wp_http_referer' ) );
			wp_safe_redirect( $redirect_url );
			exit;
		}

		$list_table = new ContactsTable();
		$list_table->process_bulk_action();

		if ( 'delete' === $list_table->current_action() ) {
			check_admin_referer( 'bulk-contacts' );

			$ids       = isset( $_GET['ids'] ) ? map_deep( wp_unslash( $_GET['ids'] ), 'intval' ) : array();
			$ids       = wp_parse_id_list( $ids );
			$performed = 0;

			foreach ( $ids as $id ) {
				$contact = sende_get_contact( $id );
				if ( $contact && wp_delete_post( $contact->ID, true ) ) {
					++$performed;
				}
			}

			if ( ! empty( $performed ) ) {
				// translators: %s: number of accounts.
				send_emails()->flash_notice( sprintf( esc_html__( '%s item(s) deleted successfully.', 'send-emails' ), number_format_i18n( $performed ) ) );
			}

			if ( ! headers_sent() ) {
				// Redirect to avoid resubmission.
				$redirect_url = remove_query_arg( array( 'action', 'action2', 'ids', '_wpnonce', '_wp_http_referer' ) );
				wp_safe_redirect( $redirect_url );
				exit;
			}
		}
	}

	/**
	 * Add settings page under WordPress settings menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_settings_page() {
		add_submenu_page(
			'send-emails',
			__( 'Settings', 'send-emails' ),
			__( 'Settings', 'send-emails' ),
			'manage_options',
			'send-emails-settings',
			array( $this, 'settings_page' )
		);
	}

	/**
	 * Process email submission.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function admin_page() {
		wp_verify_nonce( '_nonce' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Compose Email', 'send-emails' ); ?></h1>
			<p><?php esc_html_e( 'Compose and send emails to your users.', 'send-emails' ); ?></p>

			<?php
			// Show success/error messages.
			if ( isset( $_GET['message'] ) && 'success' === $_GET['message'] ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Email sent successfully!', 'send-emails' ) . '</p></div>';
			} elseif ( isset( $_GET['message'] ) && 'error' === $_GET['message'] ) {
				echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Failed to send email. Please try again.', 'send-emails' ) . '</p></div>';
			}

			$recipient_email = isset( $_GET['recipient_email'] ) ? sanitize_email( wp_unslash( $_GET['recipient_email'] ) ) : '';
			?>

			<form id="send-emails-form" method="POST" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="email_subject"><?php esc_html_e( 'Subject', 'send-emails' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input type="text" id="email_subject" name="email_subject" class="regular-text" required />
							<p class="description"><?php esc_html_e( 'Enter the email subject.', 'send-emails' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="email_to"><?php esc_html_e( 'To', 'send-emails' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input type="text" id="email_to" name="email_to" class="regular-text" value="<?php echo esc_attr( $recipient_email ); ?>" required />
							<p class="description"><?php esc_html_e( 'Enter the receiver email address. Multiple emails can be separated by commas.', 'send-emails' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="email_cc"><?php esc_html_e( 'CC', 'send-emails' ); ?></label>
						</th>
						<td>
							<input type="text" id="email_cc" name="email_cc" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Enter CC for this email.Multiple emails can be separated by commas.', 'send-emails' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="email_bcc"><?php esc_html_e( 'BCC', 'send-emails' ); ?></label>
						</th>
						<td>
							<input type="text" id="email_bcc" name="email_bcc" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Enter BCC for this email. Multiple emails can be separated by commas.', 'send-emails' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="email_message"><?php esc_html_e( 'Message', 'send-emails' ); ?></label>
						</th>
						<td>
							<?php
							$content   = '';
							$editor_id = 'email_message';
							$settings  = array(
								'textarea_name' => 'email_message',
								'textarea_rows' => 10,
								'media_buttons' => false,
							);
							wp_editor( $content, $editor_id, $settings );
							?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sendemails_email_attachments"><?php esc_html_e( 'Attachments', 'send-emails' ); ?></label>
						</th>
						<td>
							<div id="file-uploader">
								<input type="file" id="sendemails_email_attachments" name="email_attachments[]" multiple accept=".png,.jpg,.jpeg,.gif,.webp,.pdf,.zip" />
								<p class="description"><?php esc_html_e( 'Select one or more files to attach to the email. Supported file types: png, jpg, jpeg, gif, webp, pdf, zip.', 'send-emails' ); ?></p>
							</div>
							<div id="selected-files" class="hidden">
								<h4><?php esc_html_e( 'Selected Files:', 'send-emails' ); ?></h4>
								<ul id="file-list"></ul>
							</div>
						</td>
					</tr>
				</table>

				<input type="hidden" name="action" value="sendemails_send_emails"/>
				<?php wp_nonce_field( 'sendemails_send_emails' ); ?>
				<?php submit_button( 'Send Email', 'primary', 'send_email_submit' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function settings_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			send_emails()->flash_notice( __( 'You do not have sufficient permissions to access this page.', 'send-emails' ), 'error' );
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Send Emails Settings', 'send-emails' ); ?></h1>
			<p><?php esc_html_e( 'Configure the settings for the Send Emails plugin.', 'send-emails' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php
				settings_fields( 'send_emails' );
				do_settings_sections( 'send-emails' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings() {
		register_setting( 'send_emails', 'sendemails_settings', array( $this, 'sanitize_settings' ) );

		// Add settings section.
		add_settings_section(
			'sendemails_general_settings',
			__( 'General Settings', 'send-emails' ),
			array( $this, 'general_settings' ),
			'send-emails'
		);

		// Progress bar color field.
		add_settings_field(
			'sendemails_from_name',
			__( 'From Name', 'send-emails' ),
			array( $this, 'from_name' ),
			'send-emails',
			'sendemails_general_settings'
		);

		// Progress bar background color field.
		add_settings_field(
			'sendemails_from_email',
			__( 'From Email', 'send-emails' ),
			array( $this, 'from_email' ),
			'send-emails',
			'sendemails_general_settings'
		);
	}

	/**
	 * Display general settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function general_settings() {
		echo '<p>' . esc_html__( 'Configure the Send Emails general settings.', 'send-emails' ) . '</p>';
	}

	/**
	 * Display from name
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function from_name() {
		$from_name = sende_get_settings( 'from_name' );
		?>
		<input type="text" name="sendemails_settings[from_name]" id="sendemails_settings[from_name]" value="<?php echo esc_attr( $from_name ); ?>" class="regular-text" />
		<p class="description"><?php esc_html_e( 'Enter the from name for the email. This will be displayed as the sender name.', 'send-emails' ); ?></p>
		<?php
	}

	/**
	 * Display from email
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function from_email() {
		$from_email = sende_get_settings( 'from_email' );
		?>
		<input type="email" name="sendemails_settings[from_email]" id="sendemails_settings[from_email]" value="<?php echo esc_attr( $from_email ); ?>" class="regular-text" />
		<p class="description"><?php esc_html_e( 'Enter the from email for the email. This will be used as the sender email.', 'send-emails' ); ?></p>
		<?php
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $settings Settings to sanitize.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function sanitize_settings( $settings ) {
		$sanitized_settings = array();

		// Sanitize the progress bar color.
		$sanitized_settings['from_name'] = isset( $settings['from_name'] ) ? sanitize_text_field( $settings['from_name'] ) : '';

		// Sanitize the form email.
		$sanitized_settings['from_email'] = isset( $settings['from_email'] ) ? sanitize_email( $settings['from_email'] ) : '';

		return $sanitized_settings;
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook The current admin page hook.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts( $hook ) {
		$screen_ids = array(
			'toplevel_page_send-emails',
			'send-emails_page_sende-contacts',
			'send-emails_page_send-emails-settings',
		);

		if ( ! in_array( $hook, $screen_ids, true ) ) {
			return;
		}

		wp_enqueue_style( 'sende-admin', SENDEMAILS_URL . 'assets/css/admin.css', array(), SENDEMAILS_VERSION );
		wp_enqueue_script( 'sende-admin', SENDEMAILS_URL . 'assets/js/admin.js', array( 'jquery' ), SENDEMAILS_VERSION, true );
	}
}
