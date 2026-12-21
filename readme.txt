=== PK Checkout for WooCommerce ===
Contributors: asimcreative
Tags: woocommerce, pakistan, checkout, cash on delivery, phone validation
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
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

= Is it free, and does it make any external requests or collect data? =

It is free and open source under GPL-2.0-or-later, and it makes no external requests. Everything, including the city list, is bundled. There is no tracking, telemetry or remote call of any kind.

= Does it work with the WooCommerce Checkout block? =

Partly. The classic checkout is fully supported. On the Checkout block, the province list and server-side billing phone validation work; the city dropdown and the COD fee do not. COD min/max and city rules are applied when the order is placed but may not hide COD in the block's list beforehand. See Block checkout support in the README.

= Will this change my existing orders? =

No. Orders are never modified. Province codes stay WooCommerce's codes, so old orders display exactly as before. Only new checkouts get the normalised phone number.

= A city is missing from the dropdown. What can I do? =

Keep Other cities enabled so customers can type it, or add it with the pkwc_cities filter. Pull requests that add well-known cities (with the correct province) are welcome.

= Why are former FATA towns listed under Khyber Pakhtunkhwa? =

FATA was merged into Khyber Pakhtunkhwa in 2018. WooCommerce still ships the TA (FATA) state code, so the plugin keeps it in the province list, but towns such as Parachinar, Khar, Miranshah and Wana are tagged KP. With province filtering on, choosing FATA lists all cities.

= Why did a customer who typed +92 0300 1234567 get an error? =

That number has an extra 0 after the country code, which is not a valid dialled format. The error message shows the accepted formats (0300 1234567 or +92 300 1234567). If you prefer to accept it, use the pkwc_phone_is_valid and pkwc_normalized_phone filters.

= Which total do the COD minimum and maximum use? =

Items after discounts plus shipping, including tax, excluding fees. See Cash on delivery in the README.

= Does the COD fee update when the customer switches payment method? =

Yes, on the classic checkout the plugin refreshes the order review when the payment method changes.

= Does it work with the "Pay for order" page? =

COD rules are not applied on the order-pay page because there is no cart there; the order was already created.

= Can I translate it? =

Yes. The text domain is woocommerce-pk-checkout; place translation files in wp-content/languages/plugins/ or the plugin's languages/ folder.

= What happens on uninstall? =

Deleting the plugin from the Plugins screen removes all pkwc_ options (on every site of a multisite network). Orders are left untouched.

== Changelog ==

= 1.1.0 - 2026-12-21 =

* Added: a warning on the settings tab when the COD minimum is higher than the maximum, which hides COD for every order.
* Fixed: COD minimum and maximum are inclusive again when the cart total carries floating-point noise.
* Fixed: mobile numbers pasted with invisible characters, an en dash or a non-breaking hyphen are accepted.

= 1.0.0 - 2026-12-16 =

* Initial release: province ordering, searchable city dropdown with 164 bundled cities, Pakistani mobile validation and normalisation, COD minimum/maximum, COD fee and per-city COD hiding, HPOS compatibility declaration.

== Upgrade Notice ==

= 1.1.0 =

Fixes COD at exactly the minimum or maximum total and mobile numbers pasted with invisible characters.

= 1.0.0 =

Initial release.
