=== Send Emails — Newsletters, Automation & Email Marketing for WordPress ===
Contributors: beautifulplugins
Tags: email, email marketing, newsletter, automation, send emails
Tested up to: 7.2
Stable tag: 2.9.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Newsletter, Automation & Email Marketing for WordPress to send emails, create email campaigns, and track email performance on your website.

== Description ==
[**Send Emails**](https://beautifulplugins.com/plugins/send-emails-pro/) runs your email marketing inside WordPress. Collect subscribers, send newsletters, automate follow-ups and see what people open and click. Your list stays on your own site, with no limit on contacts or emails.

[**🚀 Upgrade to Pro**](https://beautifulplugins.com/plugins/send-emails-pro/) | [**💻 Live Demo Site**](https://demo.beautifulplugins.com/send-emails/) | [**📄 Plugin Documentation**](https://beautifulplugins.com/docs/send-emails/) | [**🎧 Support**](https://beautifulplugins.com/support/)

= ⚡ Automations with a drag-and-drop builder =
* Build workflows in a full-screen builder: drag in emails, waits, conditions, tags, field updates and team notifications.
* Start from ready-made automations: welcome series, new lead alert, post-purchase follow-up, first purchase VIP and tag-based nurture.
* Start them when a form is submitted, a tag is added, someone subscribes or registers, or an order is placed.

= 👥 Unlimited contacts =
* Add, search, filter and tag as many contacts as you like. They live in their own database tables, so your posts stay fast.
* Import and export CSV files with column mapping.
* See who is new, active or inactive, and optionally stop sending campaigns to people who never open.

= 🛒 Made for stores =
* Sync WooCommerce and Easy Digital Downloads customers to your contacts.
* Follow up after a first purchase, any order or a specific product.
* See the revenue that came from clicks in your emails.

= 📣 Campaigns =
* Send to everyone or to chosen tags, now or on a schedule, with test emails first.
* Large campaigns go out in the background with an hourly limit you set.
* Personalise the subject and message with merge tags such as `{{first_name}}`.
* Start from built-in templates, add images from the Media Library, and save your own designs.
* Every campaign gets an unsubscribe link and one-click unsubscribe headers.

= 🔌 Collect subscribers =
* Forming Forms, Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms and Formidable Forms.
* WordPress registrations and comments.
* A Subscribe API with a secret key for other apps, your own code or Zapier.

= 📊 Logs and tracking =
* Every email is logged with its status and any error, and can be resent.
* Optional open and click tracking, off by default.
* Export or erase a person's data with the WordPress privacy tools.

= ⭐ Send Emails Pro =
[Send Emails Pro](https://beautifulplugins.com/plugins/send-emails-pro/) adds:

* SMTP, Amazon SES, SendGrid, Mailgun and Postmark sending.
* Automatic bounce and complaint handling.
* Saved segments and A/B testing.
* Clicks per link, and opens by device and country.
* Custom contact fields, double opt-in, birthday automations, team roles, CSV reports and five more email designs.

= How to send your first campaign =
1. Go to **Send Emails > Settings** and set your sender name and email address.
2. Go to **Send Emails > Contacts** and add or import your contacts, or connect a form under **Send Emails > Integrations**.
3. Go to **Send Emails > Campaigns**, click **New campaign** and choose who gets it.
4. Write your email or pick a template, and send yourself a test.
5. Send it now or schedule it, then follow the results in the campaign list.

For a quick one-off email with CC, BCC and attachments, use **Send Emails > Compose**.

= Requirements =
* WordPress 6.5 or higher
* PHP 7.4 or higher
* A website that can send email. If your host's mail is unreliable, use an SMTP plugin or Send Emails Pro.

== Installation ==
1. In WordPress, go to **Plugins > Add New Plugin** and search for "Send Emails", or upload the plugin files to `/wp-content/plugins/send-emails`.
2. Activate the plugin.
3. Go to **Send Emails > Settings** and set your sender name and email address.
4. Follow the getting-started checklist on the Send Emails dashboard.

== For Developers ==
Contacts, tags, campaigns, automations and logs are stored in custom, indexed database tables and are available through the `sende/v1` REST API. The admin is a React app built on the official `@wordpress/*` packages.

Some of the available hooks and filters:
* `sende_email_to`, `sende_email_subject`, `sende_email_body`, `sende_email_headers`, `sende_email_attachments` - Filter an email before it is sent.
* `sende_email_sent` / `sende_email_failed` - Actions fired after a send is logged.
* `sende_merge_tags` - Add your own merge tags.
* `sende_rest_controllers` - Register additional `sende/v1` REST controllers.
* `sende_settings_fields` - Register additional settings keys and sanitizers.
* `sende_admin_app_data` - Extend the boot data passed to the React admin app.
* `sende_manager_capability` - Change the capability required to manage the plugin.
* Model lifecycle hooks: `sende_inserted_{type}`, `sende_updated_{type}`, `sende_deleted_{type}` and status transition hooks such as `sende_contact_status_transition`.

See the [Developer Reference](https://beautifulplugins.com/docs/send-emails/developers/) for the full list.

== Frequently Asked Questions ==
= Is there a limit on contacts or emails? =
No. Both are unlimited. You can set an hourly sending limit so you stay within your host's rules.

= Can I automate email sequences? =
Yes. Go to **Send Emails > Automations**, pick a ready-made automation or start from scratch, and drag in the steps. New automations stay inactive until you turn them on.

= Which form plugins does it work with? =
Forming Forms, Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms and Formidable Forms, plus WordPress registrations and comments. Other apps can use the Subscribe API.

= Does it work with WooCommerce and Easy Digital Downloads? =
Yes. Customers become contacts, orders can start automations, and the dashboard shows revenue from email clicks.

= My emails are not arriving. What can I do? =
Open **Send Emails > Logs** to see the exact error. The free plugin sends through your website's own mail, which many hosts limit. An SMTP plugin or Send Emails Pro usually fixes it, together with SPF and DKIM records for your domain.

= Can I send to several people, with CC, BCC and attachments? =
Yes. Use **Send Emails > Compose** and separate addresses with commas. File sizes depend on your host's upload limit.

= How do unsubscribes work? =
Every campaign has a personal unsubscribe link and the one-click unsubscribe headers that Gmail and Yahoo require. People who unsubscribe are skipped by every later campaign.

= Does it help with privacy laws such as the GDPR? =
It gives you the tools: consent fields for forms, unsubscribe links, tracking that is off by default, and support for **Tools > Export Personal Data** and **Tools > Erase Personal Data**. It also suggests text for your privacy policy. Complying with the law depends on how you use them.

= Where is my data stored? =
In your own WordPress database. It is kept when you delete the plugin, unless you turn on data removal in the settings.

= Where can I get help? =
Read the [documentation](https://beautifulplugins.com/docs/send-emails/) or ask in the support forum.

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
= 2.9.5 =
* New: Export or erase a person's data with the WordPress privacy tools (Tools > Export Personal Data and Erase Personal Data). This covers contacts, tags, custom data, automation runs and the email log. Erased log entries are anonymised so campaign statistics stay correct.
* New: Suggested text for your privacy policy under Settings > Privacy.
* New: "Add media" button in every email editor, to insert images from the Media Library in Visual and HTML mode.
* New: The WordPress.org Live Preview opens with sample contacts, tags, a draft campaign and an automation.
* New: A request to review the plugin after a campaign reaches 10 or more people. It shows only on Send Emails screens, and "Never" turns it off for good.
* Improvement: Shorter, clearer plugin page.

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
= 2.9.5 =
Adds support for the WordPress personal data export and erase tools, and an "Add media" button in the email editor.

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
