=== Send Emails — Newsletters, Automation & Email Marketing for WordPress ===
Contributors: beautifulplugins
Tags: email, email marketing, newsletter, automation, send emails
Tested up to: 7.2
Stable tag: 2.9.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Newsletter, Automation & Email Marketing for WordPress to send emails, create email campaigns, and track email performance on your website.

== Description ==
[**Send Emails**](https://beautifulplugins.com/plugins/send-emails-pro/) is a powerful and easy-to-use WordPress plugin that helps you manage email marketing directly from your WordPress dashboard. Create and send newsletters, automate email sequences, and track campaign performance effortlessly.

Send Emails — Email Marketing Plugin is a straightforward solution for WordPress administrators who need to send emails quickly and efficiently directly from the WordPress admin dashboard. Send Emails is a simple and efficient email marketing plugin that allows administrators to easily send emails directly from the WordPress admin panel. With support for multiple recipients, CC, BCC, attachments, and rich text editing, this plugin makes it easy to manage and send personalized email campaigns. Send Emails is fully responsive, customizable, and lightweight, making it the perfect solution for managing your email marketing efforts. Download Send Emails today and start sending emails, creating email campaigns, and tracking email performance on your website!

[**🚀 Upgrade to Pro**](https://beautifulplugins.com/plugins/send-emails-pro/) | [**💻 Live Demo Site**](https://demo.beautifulplugins.com/send-emails/) | [**📄 Plugin Documentation**](https://beautifulplugins.com/docs/send-emails/) | [**🎧 Support**](https://beautifulplugins.com/support/)

=== ✨ Key Features of Send Emails ===
- **Newsletter Campaigns** - Design and send professional newsletters.
- **Automation** - Build email workflows in a full-screen drag-and-drop builder, or start from ready-made recipes (welcome series, lead alert, post-purchase follow-up and more).
- **Email Templates** - Start from built-in designs, save your own and reuse them in every email.
- **Engagement Tracking & List Cleaning** - Every contact is marked New, Active or Inactive; optionally stop sending campaigns to people who never open.
- **Subscribe API** - Add subscribers (with tags) from other apps, your demo site or Zapier with a secure API key.
- **Subscriber Management** - Maintain and segment email lists easily.
- **Performance Tracking** - Monitor open rates, clicks, and more.
- **Send Emails to Multiple Recipients:** - Send emails to multiple recipients by entering multiple email addresses separated by commas.
- **Support for CC and BCC Fields:** - Add CC (Carbon Copy) and BCC (Blind Carbon Copy) recipients to your emails.
- **Rich Text Email Composition with WordPress Editor:** - Compose emails using the WordPress editor, allowing for rich text formatting and easy content creation.
- **HTML and Plain Text Email Support:** - Send emails in both HTML and plain text formats.
- **Email Preview:** - Preview your email before sending it to ensure it looks perfect.
- **Email Logs:** - Keep track of sent emails with a log of all outgoing messages.
- **Email Scheduling:** - Schedule emails to be sent at a later date and time.
- **Email Tracking:** - Track email opens and clicks to measure engagement.
- **GDPR Compliant:** - Ensure compliance with data protection regulations.
- **Customizable Email Templates:** - Create and customize email templates to match your brand.
- **Responsive Design:** - Fully responsive design that works on all devices.
- **Email Validation:** - Validate email addresses to ensure they are correctly formatted.
- **Spam Protection:** - Built-in spam protection to prevent spam emails.
- **File Attachments Support:** - Multiple file attachments can be added to emails.
- **Configurable Sender Name and Email Address:** - Customize the sender name and email address for outgoing emails.
- **Simple and Intuitive User Interface:** - Easy-to-use interface for composing and sending emails.
- **Easy to use:** - Simple and easy-to-use plugin.
- **Lightweight:** - Lightweight and fast-loading plugin.
- **Developer Friendly:** - Developer-friendly with hooks and filters for advanced customizations.

== Why Choose Send Emails? ==
* Easy to Use: Send Emails is easy to use and provides a simple and intuitive user interface for composing and sending emails.
* Fully Customizable: Send Emails is fully customizable and allows you to configure the sender details, email content, and other settings as needed.
* Responsive: Send Emails is fully responsive and works on all devices, ensuring a seamless user experience.
* Lightweight: It is a lightweight and fast-loading plugin that won't slow down your website.
* Save Time and Effort: Send Emails saves you time and effort by providing a quick and efficient way to send emails directly from your WordPress admin panel.
* Secure and Reliable: Send Emails are secure and reliable, so you can use them confidently.
* GDPR Compliant: Send Emails is GDPR-compliant, so you can rest assured that your site complies with data protection regulations.
* Performance Optimized: It is efficiently coded to ensure fast loading times and optimal performance. There is no bloat or unnecessary features.
* Developer-Friendly: The plugin offers hooks and filters for advanced customizations, allowing developers to easily extend its functionality as needed.
* Regular Updates: Consistent updates to ensure compatibility with the latest versions of WordPress.
* Dedicated Support: Access to comprehensive support and documentation. A responsive support team is ready to assist with any issues.
* Compatibility: Compatible with a wide range of WordPress themes and plugins. Tested extensively to ensure smooth integration.
* Open Source: This is fully open-source software with a GPLv2 or later license. You are free to modify and distribute it under the license terms.
* Trusted Solution: Developed by a reputable team with more than 7 years of experience in WordPress plugin development. Trusted by thousands of users worldwide.

Choosing Send Emails is the best decision you can make for your website. Download Send Emails today and start sending emails, creating email campaigns, and tracking email performance on your website!

= How to Use Send Emails? =
1. Navigate to "Send Emails" in your WordPress admin menu
2. Fill in the email details (To, CC, BCC, Subject, Message)
3. Optional: Add file attachments
4. Click "Send Email"
5. Done! Your email has been sent.

== Get Started Today: ==
Install Send Emails from the WordPress plugin repository and activate it on your website. Once activated, you can configure the plugin settings and start sending emails directly from your WordPress admin panel. Download Send Emails today and start sending emails, creating email campaigns, and tracking email performance on your website!

= Requirements =
* WordPress 6.5 or higher
* PHP 7.4 or higher
* A properly configured email system on your hosting
* A working WordPress installation

= Compatibility =
This plugin is compatible with:
* All major WordPress versions
* Multisite installations
* Most WordPress themes

= Translations =
The plugin is translation-ready. Contributions for translations are welcome!

== Installation ==
1. Download the plugin from WordPress.org and upload the plugin files to the `/wp-content/plugins/send-emails` directory, or install the plugin directly through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' menu in WordPress
3. To configure the plugin, Navigate to the WordPress Admin Dashboard and reach the "Send Emails->Settings" screen.
4. Use the "Send Emails" menu to compose, start creating and sending email campaigns!
5. Cheers, Enjoy the plugin!

== For Developers ==
Send Emails offers various hooks and filters for developers to extend its functionality.

Since 2.0.0 the plugin stores contacts, tags and email logs in custom, indexed database tables (never wp_posts/wp_postmeta), exposes everything through the `sende/v1` REST API, and renders its admin as a React app built entirely on official `@wordpress/*` packages.

Below are some of the available hooks and filters:
* `sende_email_to` - Filter the recipient email addresses.
* `sende_email_subject` - Filter the email subject.
* `sende_email_body` - Filter the email body content.
* `sende_email_headers` - Filter the email headers.
* `sende_email_attachments` - Filter the email attachments array.
* `sende_email_sent` / `sende_email_failed` - Actions fired after a send is logged.
* `sende_rest_controllers` - Register additional `sende/v1` REST controllers.
* `sende_settings_fields` - Register additional settings keys and sanitizers.
* `sende_admin_app_data` - Extend the boot data passed to the React admin app.
* `sende_manager_capability` - Change the capability required to manage the plugin.
* Model lifecycle hooks: `sende_inserted_{type}`, `sende_updated_{type}`, `sende_deleted_{type}` and status transition hooks such as `sende_contact_status_transition`.

== Frequently Asked Questions ==
= How do I use Send Emails? =
To use Send Emails, install the plugin from the WordPress plugin repository and activate it on your website. Once activated, you can configure the plugin settings and send emails directly from your WordPress admin panel.

= Can I send emails to multiple recipients? =
Yes, you can enter multiple email addresses separated by commas in the To, CC, and BCC fields.

= What file types can I attach? =
You can attach the most common file types. However, some hosting providers might have restrictions.

= Is there a limit to the number of attachments? =
The limit depends on your hosting provider's email and upload configurations.

= Can I customize the sender's email and name? =
Yes, go to Send Emails > Settings to configure the sender details.

= Is Send Emails easy to use? =
Yes, Send Emails is easy to use and provides a simple and intuitive user interface for composing and sending emails.

= Is Send Emails responsive? =
Yes, Send Emails is fully responsive and works on all devices.

= Is Send Emails lightweight? =
Yes, Send Emails is a lightweight and fast-loading plugin that won't slow down your website.

= Is Send Emails secure and reliable? =
Yes, Send Emails is secure and reliable, so you can confidently use it.

= Is Send Emails performance optimized? =
Yes, Send Emails is efficiently coded to ensure fast loading times and optimal performance. The plugin does not contain bloat or unnecessary features.

= Is Send Emails developer friendly? =
Yes, Send Emails offers hooks and filters for advanced customizations. You can easily extend the plugin's functionality as needed.

= Is Send Emails regularly updated?
Yes, Send Emails is consistently updated to ensure compatibility with the latest versions of WordPress.

= Is there support available for Send Emails? =
Yes, comprehensive support and documentation are available for Send Emails. The support team is responsive and ready to assist with any issues.

= Is Send Emails compatible with other plugins and themes? =
Yes, Send Emails is compatible with many WordPress themes and plugins. It has been extensively tested to ensure smooth integration.

= Is Send Emails open source? =
Yes, Send Emails is fully open-source with a GPLv2 or later license. You can modify and distribute the plugin under the license terms.

= Is Send Emails a trusted solution? =
Yes, Send Emails is developed by a reputable team with more than 7 years of experience in WordPress plugin development. It is trusted by thousands of users worldwide.

= Can I automate email sequences? =
Yes, you can create email automation workflows to send emails based on user actions.

= Is it compatible with all themes and plugins? =
Yes, Send Emails is designed to work seamlessly with most themes and plugins.

== Screenshots ==
1. Dashboard — Overview of email campaigns, stats, and quick actions.
2. Compose Email — Create and send emails with rich text formatting and attachments.
3. Campaigns — Manage and track email campaigns with detailed statistics.
4. Contacts — Manage your email lists and subscribers with ease.
5. Automations — Build automated email workflows with the drag-and-drop builder.
6. Logs — View detailed logs of sent emails, including status and errors.
7. Integrations — Connect with popular form plugins and e-commerce platforms for lead capture and customer engagement.
8. Settings — Configure plugin settings, sender details, and email preferences.

== Changelog ==
= 2.9.4 =
* New: Christmas & New Year Sale notice: 60% OFF every BeautifulPlugins Pro plugin with code XMAS60, until 3 January 2027. Only administrators see it, it can be snoozed or dismissed, and it is hidden while Send Emails Pro is active. It replaces the expired Black Friday notice.

= 2.9.3 =
* Compatibility: Tested with WordPress 7.2.

= 2.9.2 =
* New: "Settings" and "Go Pro" links on the Plugins screen, and an "Upgrade to Pro" item at the bottom of the Send Emails menu. Both are hidden while Send Emails Pro is active.

= 2.9.1 =
* Fix: The "Install Forming Forms" and "Activate Forming Forms" buttons on the Integrations page now work; previously they did nothing — their links were malformed, so WordPress never received the plugin name or security token.

= 2.9.0 =
* New: Drag-and-drop automation builder — adding or editing an automation now opens a full-screen visual canvas. Drag blocks from the palette into the flow, reorder steps by dragging, insert steps with "+" between cards, and edit each step in a side panel. Unfinished steps are flagged and must be completed before an automation can be activated.
* New: Automation recipes — start from a Welcome series, New lead alert, Post-purchase follow-up, First purchase VIP or Tag-based nurture, or from scratch.
* New: Condition step — check the contact anywhere in a flow (all or any rules); contacts who don't match leave the automation and their run shows "Exited".
* New: Notify team step — email yourself or your team about the contact (defaults to the site admin).
* Improvement: The builder shows total runs, completed runs and emails sent, plus how many contacts are waiting, exited or failed at each step. The run log now names each step.
* Improvement: "Update contact field" can change the subscription status.
* Dev: New hooks `sende_automation_step_types`, `sende_automation_condition_types`, `sende_automation_execute_step`, `sende_automation_condition_matches`, `sende_automation_run_exited`; JS filters `sende.admin.automationBlocks`, `sende.admin.automationRecipes`, `sende.admin.automationTriggerIcon`, `sende.admin.automationTriggerDescription`; REST `GET /sende/v1/automations/{id}/stats`.

= 2.8.0 =
* New: Email templates are now part of the free plugin — a Templates page with a gallery of built-in designs, your saved templates (create, edit, duplicate, delete, preview) and "Use in Compose". Every email editor has a Templates menu and "Save as template". Templates saved with Send Emails Pro carry over.
* New: Engagement tracking — each contact shows New, Active or Inactive with last emailed / opened / clicked dates, an Engagement filter and a Reactivate button. Optional sunset policy stops campaigns from going to contacts who missed the last N emails in a row (automations and one-off emails are never affected).
* New: Subscribe API — `POST /wp-json/sende/v1/subscribe` with an API key lets other apps create or update subscribers and add tags by slug (optionally creating missing tags).
* New: Redesigned admin — grouped navigation with a "+ New" menu, a dashboard with a getting-started checklist, quick actions and recent campaigns, clickable list rows, campaign open/click columns and sending progress, failure reasons in the email log, tabbed settings with an unsaved-changes bar, and a cleaner Integrations screen.
* Improvement: Compose now offers templates and merge tags (personalised when sending to one contact); CC/BCC are tucked behind a link.
* Improvement: Tags screen rebuilt with search, bulk delete and contact counts that open the filtered contact list.
* Fix: Deleting a contact always removes its tag links, so tag counts stay accurate.
* Dev: The settings page slug is now `sende-settings`. New hooks: `sende_api_subscribed`, `sende_contact_engaged`, `sende_sunset_enabled`, `sende_builtin_email_templates`, `sende_rest_template_saved`, `sende_subscribe_api_fields`.

= 2.7.0 =
* New: Forming Forms (forming-form-builder) is now the first-class form integration, with an Install / Activate button on the Integrations screen. BeautyForms is no longer maintained: sites still running it keep capturing leads and see a notice recommending Forming.
* New: Visual email editor for Compose, Campaigns and Automations — formatting toolbar, HTML source view, live preview, one-click merge tags and starter templates (plain, newsletter, announcement).
* New: All admin notices are handled by one Notices class: promotional notices (with Remind Me Later / Dismiss), one-time flash messages and the migration progress notice. Promotional notices load their script only when shown and never appear while Send Emails Pro is active.
* New: Helpful sidebar on Settings, Compose and Integrations with documentation, support and recommended plugins.
* Improvement: The old v1.x contact data (already migrated to the new tables) is cleaned up automatically in the background. Filter `sende_cleanup_legacy_data` keeps it.
* Improvement: Legacy contact helpers and form handlers now use the new contact tables.
* Dev: New campaign extension points — `sende_campaign_recipient_types`, `sende_campaign_recipient_query`, `sende_campaign_recipient_sql`, `sende_campaign_content`, `sende_campaign_batch_limit`, `sende_campaign_statuses`, `sende_rest_campaign_saved`, campaign meta (`sende_campaignmeta`), and JS filters for the campaign editor, contacts columns, email templates and sidebar.
* Dev: PHPUnit test suite (`composer test`).

= 2.6.1 =
* Compatibility: Tested with WordPress 7.1.

= 2.6.0 =
* Dev: All option names now use the plugin's canonical `sende_` prefix (was `sendemails_`); existing values migrate automatically on update.
* Dev: The `sendemails_email_to/subject/body/headers/attachments`, `sendemails_merge_tags` and `sendemails_form_submitted` hooks are renamed to `sende_email_*`, `sende_merge_tags` and `sende_form_submitted`. The old names still fire but are deprecated — update your snippets.

= 2.5.0 (19 July 2026) =
* New: WooCommerce and Easy Digital Downloads integrations — paying customers sync to contacts (opt-in) with order aggregates (total spent, order count, last order, purchased products) as contact meta.
* New: Purchase automation triggers — order placed, first purchase, specific product purchased.
* New: Campaign purchase filter — send only to customers or only to non-customers.
* New: Dashboard shows revenue attributed to tracked email clicks.
* New: Contacts CSV import — upload a file, adjust the auto-detected column mapping, assign tags and watch batched progress; existing contacts are updated (empty fields filled, tags appended), never duplicated.
* New: Contacts CSV export — download all contacts or the current filtered view, tags included, fetched in batches so large lists export reliably.

= 2.4.0 =
* New: Automations — trigger → conditions → steps. Triggers: form submitted, tag added, contact created/subscribed, user registered.
* New: Actions — send email (merge tags), add/remove tag, wait (minutes/hours/days), update contact field. Conditions: has/doesn't have tag, field equals, subscription status.
* New: Automations screen with a vertical step-list editor, activate/deactivate toggle and per-automation run log.
* New: Delayed steps resume via WP-Cron with an admin-request fallback, so automations finish even on hosts with broken cron.

= 2.3.0 =
* New: Form integrations — capture leads from BeautyForms Form Builder (first-class), Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable Forms and WordPress registrations/comments.
* New: Integrations screen with per-integration enable toggles, tag assignment, opt-in (consent) field and contact field mapping with auto-detection.
* New: Submissions never create duplicates — existing contacts are updated and tags appended; the contact source records which form created it.
* Developer: `sendemails_form_submitted` action and `sende_form_integrations` filter for custom integrations.

= 2.2.0 =
* New: Campaigns — one-time bulk sends to all subscribers or contacts with specific tags, sent in resumable background batches.
* New: Campaign scheduling, pause/resume, test sends and per-campaign stats (sent, failed, opens, clicks).
* New: Merge tags in subject and body ({{first_name}}, {{email}}, {{company}}, …) with the `sendemails_merge_tags` filter.
* New: Legally required unsubscribe handling — tokenized unsubscribe link (auto-appended footer), one-click List-Unsubscribe headers, public confirmation page.
* New: "Emails per hour" rate limit setting for campaign sending.

= 2.1.0 =
* New: Email logs — every send is recorded with sent/failed status and the failure reason.
* New: Open and click tracking (optional, off by default in your privacy policy's favor — enable under Settings > Tracking).
* New: Dashboard with sending stats (sent, failed, open rate, click rate) and a per-day chart.
* New: Email Logs screen with filters, detail view and one-click resend.
* New: Modern app header with quick navigation on all plugin screens.
* New: Delete-data-on-uninstall setting; the plugin now cleans up after itself when you opt in.

= 2.0.0 =
* New: Complete rewrite of the admin as a React app built on official WordPress packages.
* New: Contacts, tags and settings are managed through the new `sende/v1` REST API.
* New: Contacts and tags now live in fast custom database tables; existing contacts are migrated automatically in the background.
* Improved: Contact list with instant search, filters, sorting and bulk actions.
* Developer: New extension points for add-ons (REST controllers, settings fields, admin app data, capabilities).

= 1.1.1 =
* Fix: Few known issues.

= 1.1.0 =
* New: Added contacts management feature to easily manage email lists and subscribers.
* Fix: Few minor bugs and performance improvements.
* Compatibility: Check compatibility with the latest version of WordPress v6.9.

= 1.0.3 =
* New: Added filter hook to modify email content before sending.

= 1.0.2 =
* Fix: Few known issues and bugs.

= 1.0.1 =
* Fix: Few minor bugs and performance improvements.

= 1.0.0 =
* Initial release of the plugin.

== Upgrade Notice ==
= 2.9.4 =
Adds the Christmas & New Year Sale notice (dismissible, administrators only).

= 2.9.3 =
Compatibility: Tested with WordPress 7.2.

= 2.0.0 =
Major rewrite: new React admin, REST API and custom-table storage. Contacts are migrated automatically in the background. Please backup your site before updating.

== License ==
Send Emails is distributed under the terms of the GNU General Public License v2 (GPLv2). You may use, modify, and distribute this software under the terms of the GPLv2 license. See http://www.gnu.org/licenses/gpl-2.0.html for more details.

== Support ==
For support, please use the WordPress.org support forums or contact us through our website.
