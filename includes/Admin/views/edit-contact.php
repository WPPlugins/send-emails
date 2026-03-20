<?php
/**
 * Edit Contact Admin View.
 *
 * This file renders the admin view for editing the contact.
 *
 * @package SendEmails\Admin\Views
 * @since 1.0.0
 * @var \WP_Post $contact The contact post object.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$first_name          = get_post_meta( $contact->ID, '_sende_first_name', true );
$last_name           = get_post_meta( $contact->ID, '_sende_last_name', true );
$phone               = get_post_meta( $contact->ID, '_sende_phone', true );
$company             = get_post_meta( $contact->ID, '_sende_company', true );
$job_title           = get_post_meta( $contact->ID, '_sende_job_title', true );
$website             = get_post_meta( $contact->ID, '_sende_website', true );
$country             = get_post_meta( $contact->ID, '_sende_country', true );
$date_of_birth       = get_post_meta( $contact->ID, '_sende_date_of_birth', true );
$subscription_status = get_post_meta( $contact->ID, '_sende_subscription_status', true );
$source              = get_post_meta( $contact->ID, '_sende_source', true );
$notes               = $contact->post_content;
$contact_tags        = wp_get_post_terms(
	$contact->ID,
	'sende_contact_tag',
	array(
		'fields' => 'ids',
	)
);

if ( is_wp_error( $contact_tags ) ) {
	$contact_tags = array();
}

if ( empty( $subscription_status ) ) {
	$subscription_status = 'subscribed';
}
?>
<div class="wrap sende-wrap">
	<h1>
		<?php esc_html_e( 'Edit Contact', 'send-emails' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=sende-contacts&add' ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Add Another', 'send-emails' ); ?>
		</a>
	</h1>
	<p><?php esc_html_e( 'Configure the contact details and appearance settings for the contact.', 'send-emails' ); ?></p>
	<form id="sende-form" method="POST" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<div class="columns">
			<table class="form-table">
				<tbody>
				<tr>
					<th scope="row">
						<label for="first_name"><?php esc_html_e( 'First Name', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="text" id="first_name" name="first_name" class="regular-text" placeholder="<?php esc_attr_e( 'John', 'send-emails' ); ?>" value="<?php echo esc_attr( $first_name ); ?>" />
						<p class="description"><?php esc_html_e( 'Used for personalisation in email campaigns e.g. "Hi John".', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="last_name"><?php esc_html_e( 'Last Name', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="text" id="last_name" name="last_name" class="regular-text" placeholder="<?php esc_attr_e( 'Doe', 'send-emails' ); ?>" value="<?php echo esc_attr( $last_name ); ?>" />
						<p class="description"><?php esc_html_e( 'Used alongside the first name for full personalisation.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="email"><?php esc_html_e( 'Contact Email', 'send-emails' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<input type="email" id="email" name="email" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. your-email@gmail.com', 'send-emails' ); ?>" value="<?php echo esc_attr( $contact->post_title ); ?>" required />
						<p class="description"><?php esc_html_e( 'Enter the email address for the contact. This email address will be used as the "To" address when sending emails to this contact.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="phone"><?php esc_html_e( 'Phone Number', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="tel" id="phone" name="phone" class="regular-text" placeholder="<?php esc_attr_e( '+1 234 567 8900', 'send-emails' ); ?>" value="<?php echo esc_attr( $phone ); ?>" />
						<p class="description"><?php esc_html_e( 'Optional. Used for SMS follow-ups or internal reference.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="company"><?php esc_html_e( 'Company', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="text" id="company" name="company" class="regular-text" placeholder="<?php esc_attr_e( 'Acme Corp', 'send-emails' ); ?>" value="<?php echo esc_attr( $company ); ?>" />
						<p class="description"><?php esc_html_e( 'The company or organisation this contact belongs to.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="job_title"><?php esc_html_e( 'Job Title', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="text" id="job_title" name="job_title" class="regular-text" placeholder="<?php esc_attr_e( 'Marketing Manager', 'send-emails' ); ?>" value="<?php echo esc_attr( $job_title ); ?>" />
						<p class="description"><?php esc_html_e( 'Used for audience segmentation and personalisation.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="website"><?php esc_html_e( 'Website', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="url" id="website" name="website" class="regular-text" placeholder="<?php esc_attr_e( 'https://example.com', 'send-emails' ); ?>" value="<?php echo esc_attr( $website ); ?>" />
						<p class="description"><?php esc_html_e( 'Optional website or social profile URL for this contact.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="country"><?php esc_html_e( 'Country', 'send-emails' ); ?></label>
					</th>
					<td>
						<select id="country" name="country" class="regular-text">
							<option value=""><?php esc_html_e( '— Select Country —', 'send-emails' ); ?></option>
							<?php
							foreach ( sende_get_countries() as $code => $label ) {
								?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $country, $code ); ?>><?php echo esc_html( $label ); ?></option>
								<?php
							}
							?>
						</select>
						<p class="description"><?php esc_html_e( 'Used for geo-targeted campaigns and timezone detection.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="date_of_birth"><?php esc_html_e( 'Date of Birth', 'send-emails' ); ?></label>
					</th>
					<td>
						<input type="date" id="date_of_birth" name="date_of_birth" class="regular-text" value="<?php echo esc_attr( $date_of_birth ); ?>" />
						<p class="description"><?php esc_html_e( 'Optional. Used to trigger automated birthday email campaigns.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="subscription_status"><?php esc_html_e( 'Subscription Status', 'send-emails' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<select id="subscription_status" name="subscription_status" class="regular-text" required>
							<option value="subscribed" <?php selected( $subscription_status, 'subscribed' ); ?>><?php esc_html_e( 'Subscribed', 'send-emails' ); ?></option>
							<option value="unsubscribed" <?php selected( $subscription_status, 'unsubscribed' ); ?>><?php esc_html_e( 'Unsubscribed', 'send-emails' ); ?></option>
							<option value="pending" <?php selected( $subscription_status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'send-emails' ); ?></option>
							<option value="cleaned" <?php selected( $subscription_status, 'cleaned' ); ?>><?php esc_html_e( 'Cleaned (Bounced)', 'send-emails' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Controls whether this contact receives campaign emails.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="source"><?php esc_html_e( 'Contact Source', 'send-emails' ); ?></label>
					</th>
					<td>
						<select id="source" name="source" class="regular-text">
							<option value=""><?php esc_html_e( '— Select Source —', 'send-emails' ); ?></option>
							<option value="manual" <?php selected( $source, 'manual' ); ?>><?php esc_html_e( 'Manual Entry', 'send-emails' ); ?></option>
							<option value="import" <?php selected( $source, 'import' ); ?>><?php esc_html_e( 'CSV Import', 'send-emails' ); ?></option>
							<option value="form" <?php selected( $source, 'form' ); ?>><?php esc_html_e( 'Signup Form', 'send-emails' ); ?></option>
							<option value="api" <?php selected( $source, 'api' ); ?>><?php esc_html_e( 'API', 'send-emails' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'How this contact was added. Useful for list hygiene and reporting.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Tags', 'send-emails' ); ?></label>
					</th>
					<td>
						<?php
						$tags = get_terms(
							array(
								'taxonomy'   => 'sende_contact_tag',
								'hide_empty' => false,
							)
						);

						if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) :
							?>
							<div class="sende-tags-list">
								<?php foreach ( $tags as $tag ) : ?>
									<label style="margin-right: 12px;">
										<input
											type="checkbox"
											name="contact_tags[]"
											value="<?php echo esc_attr( $tag->term_id ); ?>"
											<?php checked( in_array( (int) $tag->term_id, $contact_tags, true ) ); ?>
										/>
										<?php echo esc_html( $tag->name ); ?>
									</label>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<p class="description">
								<?php
								printf(
									wp_kses(
									/* translators: 1: Opening tag link, 2: Closing tag link. */
										__( 'No tags found. %1$sCreate a tag%2$s first.', 'send-emails' ),
										array( 'a' => array( 'href' => array() ) )
									),
									'<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=sende_contact_tag&post_type=sende_contact' ) ) . '">',
									'</a>'
								);
								?>
							</p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Assign tags to segment this contact into targeted campaigns.', 'send-emails' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="notes"><?php esc_html_e( 'Notes', 'send-emails' ); ?></label>
					</th>
					<td>
						<textarea id="notes" name="notes" class="large-text" rows="4" placeholder="<?php esc_attr_e( 'Internal notes about this contact...', 'send-emails' ); ?>"><?php echo esc_textarea( $notes ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Private notes visible only to admins. Never included in emails.', 'send-emails' ); ?></p>
					</td>
				</tr>
				</tbody>
			</table>
		</div>

		<input type="hidden" name="contact_id" value="<?php echo esc_attr( $contact->ID ); ?>"/>
		<input type="hidden" name="action" value="sende_update_contact"/>
		<?php wp_nonce_field( 'sende_update_contact' ); ?>
		<?php submit_button( 'Save Changes', 'primary', 'sende_submit' ); ?>
	</form>
</div>
