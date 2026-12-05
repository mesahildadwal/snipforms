
=== SnipForms ===
Contributors: sahildadwal
Tags: contact form, form builder, contact forms, email, smtp
Requires at least: 6.0
Tested up to:
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight WordPress form builder with AJAX submissions, email notifications, SMTP settings and submission logs.

== Description ==

SnipForms helps you create and manage contact forms on your WordPress website.

Build simple contact forms, configure email notifications and manage basic submission activity from your WordPress dashboard.

**Key Features**

* Create and manage multiple forms.
* Configure form fields.
* Customize submit button colors and text.
* Display forms using a shortcode.
* AJAX-powered frontend form submission.
* Email notifications through WordPress mail.
* Optional custom SMTP configuration.
* Test email delivery.
* Basic submission logs.
* Honeypot spam protection.
* Basic submission rate limiting.
* WordPress privacy exporter and eraser integration.
* Responsive frontend form styling.

**Shortcode**

Use the following shortcode to display a form:

[snipforms id="YOUR_FORM_ID"]

Replace YOUR_FORM_ID with the ID of your saved form.

== Installation ==

1. Upload the `snipforms` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress Plugins screen.
2. Activate SnipForms through the Plugins screen in WordPress.
3. Open the SnipForms menu in your WordPress dashboard.
4. Create a new form and configure its fields.
5. Copy the generated shortcode.
6. Add the shortcode to any page or post where you want to display the form.

== Frequently Asked Questions ==

= How do I display a form? =

Create a form in the SnipForms dashboard and copy its shortcode. Add the shortcode to a page, post or supported shortcode area.

= Can I create multiple forms? =

Yes. You can create and manage multiple forms independently.

= Can I customize the submit button? =

Yes. You can configure the button text, background color, text color and hover background color.

= Does SnipForms support SMTP? =

Yes. You can configure a custom SMTP server in the SMTP Settings section.

= How can I test email delivery? =

Open SnipForms > Test Email and send a test message to a valid email address.

= Does SnipForms protect against spam? =

SnipForms includes a honeypot field and basic submission rate limiting. These measures help reduce automated spam but do not guarantee complete spam prevention.

= Does SnipForms store complete form submissions? =

Version 1.0.0 records basic submission activity, including the form name, submitter name, email address, date and delivery status. It does not provide a full submission inbox.

== Privacy ==

SnipForms processes form information submitted by visitors to send email notifications to the configured recipient.

The plugin's submission logs may store the submitter's name, email address, form title, date and email delivery status.

SMTP settings may include server credentials stored in the WordPress options database.

Site administrators are responsible for providing appropriate privacy disclosures, managing retention of submitted information and configuring their email service securely.

SnipForms integrates with the WordPress personal data export and erasure tools for the submission information stored in its logs.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added form creation and management.
* Added configurable form fields.
* Added frontend shortcode rendering.
* Added AJAX form submission.
* Added email notifications.
* Added SMTP configuration and test email functionality.
* Added basic submission logs.
* Added honeypot spam protection and rate limiting.
* Added WordPress privacy exporter and eraser integration.
* Added responsive frontend and admin styling.
