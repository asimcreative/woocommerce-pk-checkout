=== PK Checkout for WooCommerce ===
Contributors: asimcreative
Tags: woocommerce, pakistan, checkout, cash on delivery, phone validation
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Province order, searchable city dropdown, Pakistani mobile validation and cash on delivery controls for Pakistani WooCommerce stores.

== Description ==

PK Checkout for WooCommerce fixes the checkout problems most Pakistani stores run into, on the classic WooCommerce checkout, with no external services and no tracking.

= Provinces and cities =

* Keeps WooCommerce's own Pakistan province list and codes, and lists Punjab, Sindh, Khyber Pakhtunkhwa and Balochistan first.
* Turns Town / City into a searchable dropdown of 160+ Pakistani cities while the country is Pakistan, optionally filtered by the selected province.
* Customers can still type an unlisted city, unless you turn that off.
* Developers can add or replace cities with the `pkwc_cities` filter.

= Pakistani mobile validation =

* Accepts 03001234567, 0300-1234567, +92 300 1234567, 923001234567 and 00923001234567.
* Saves every number in one format: +923001234567 or 03001234567 (your choice).
* Works on checkout and on My Account > Addresses.

= Cash on delivery controls =

* Minimum and maximum order total for COD.
* Optional COD fee with your own label (optionally taxable).
* Hide COD for selected cities.
* Rules are re-checked on the server when the order is placed.

= Good to know =

* HPOS (High-Performance Order Storage) compatible.
* Full feature set on the classic checkout (`[woocommerce_checkout]` shortcode). The Checkout block has limited support: province order and server-side billing phone validation only. The city dropdown and COD fee need the classic checkout.
* No external requests, no tracking, no custom database tables.
* Translation ready.

Source code, issues and full documentation: https://github.com/asimcreative/woocommerce-pk-checkout

== Installation ==

1. Upload the plugin zip via Plugins > Add New > Upload Plugin, or copy the `woocommerce-pk-checkout` folder to `wp-content/plugins/`.
2. Activate "PK Checkout for WooCommerce". WooCommerce must be active.
3. Go to WooCommerce > Settings > PK Checkout and review the options.

== Frequently Asked Questions ==

= Does it work with the Checkout block? =

Partly. The classic checkout is fully supported. On the Checkout block, the province list and server-side billing phone validation work; the city dropdown and the COD fee do not. COD min/max and city rules are applied when the order is placed but may not hide COD in the block's list beforehand.

= Will it change my existing orders? =

No. Orders are never modified and province codes are not changed.

= A city is missing. =

Keep "Other cities" enabled so customers can type it, or add it with the `pkwc_cities` filter.

= Which total do the COD minimum and maximum use? =

Items after discounts plus shipping, including tax, excluding fees. The COD fee never affects whether COD is offered.

= Does the plugin contact any external service? =

No. The city list is bundled and there is no tracking of any kind.

= What is removed on uninstall? =

All plugin options (prefixed `pkwc_`), on every site of a multisite network. Orders are not touched.

== Changelog ==

= 1.0.0 - 2026-12-16 =

* Initial release: province ordering, searchable city dropdown with 164 bundled cities, Pakistani mobile validation and normalisation, COD minimum/maximum, COD fee and per-city COD hiding, HPOS compatibility declaration.

== Upgrade Notice ==

= 1.0.0 =

Initial release.
