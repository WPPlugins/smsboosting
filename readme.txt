=== SMSBoosting ===
Contributors: echo1251
Tags: sms, transactional, woocommerce, notifications, messaging
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.0
License: MIT
License URI: https://opensource.org/license/mit

Send transactional SMS and WooCommerce order notices through the SMSBoosting REST API.

== Description ==

SMSBoosting is a small WordPress client for the SMSBoosting REST API. It sends
single messages, personalized batches and WooCommerce order-status notices.
It only calls endpoints that actually exist on the API.

**What it does**

* Send a single SMS to one E.164 number
* Send a batch of personalized messages in one request
* Query account balance and look up delivery status by query ID
* Page through send history
* WooCommerce order-status SMS notices (new order, processing, completed, and more), each opt-in with editable templates

**How it works**

The site owner points the plugin at the API base URL and supplies a Bearer
interface key in **Settings → SMSBoosting**. All five endpoints are POST with
a JSON body and return a standard envelope; the plugin surfaces a failed
envelope as an error rather than a false success. Recipient numbers are E.164
digits without the leading plus. The plugin stores no contacts on disk and
embeds no commercial terms.

**Developer hooks**

* `smsboosting_paths` — override API request paths for a custom deployment
* `smsboosting_api()->send_message( $numbers, $content )` — send from PHP
* `smsboosting_api()->send_bulk( $messages )`, `get_balance()`, `get_status( $ids )`, `get_history( $page, $limit )`

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the zip via Plugins → Add New.
2. Activate the plugin.
3. Go to Settings → SMSBoosting and enter your API base URL and interface key.
4. For WooCommerce, open WooCommerce → Settings → SMSBoosting and enable the order notifications you want.

== Frequently Asked Questions ==

= Does this plugin send email or collect contacts? =

No. It handles SMS delivery only and stores nothing on disk beyond the configuration options.

= Does it require an external build step? =

No. Install the zip and configure it in Settings.

= Can I change the API paths? =

Yes. Use the `smsboosting_paths` filter to map paths to your deployment.

= Does it work with WooCommerce? =

Yes. When WooCommerce is active, a WooCommerce → Settings → SMSBoosting tab lets you enable order-status SMS notices. Each notice is off by default and uses an editable template. The API must be configured first.

= What number format does it expect? =

E.164 digits without a leading plus, for example `12025550123`. Formatting and a leading plus are stripped automatically.

== Changelog ==

= 0.3.0 =
* Rework the HTTP client against the real REST API: five POST endpoints, `numbers`/`content` fields, envelope error handling, E.164 digits without leading +.
* Remove the OTP / verification and route-lookup features: the API does not provide those endpoints.
* Update settings and documentation accordingly.

= 0.2.0 =
* Add WooCommerce order-status notifications with opt-in templates and E.164 phone normalization.
* Add "Getting started" link in settings.

= 0.1.0 =
* Initial release.
