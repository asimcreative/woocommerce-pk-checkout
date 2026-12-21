# PK Checkout for WooCommerce: Pakistani cities, mobile number validation and COD rules

PK Checkout for WooCommerce is a free, open-source plugin for Pakistani WooCommerce stores that reorders the provinces, adds a searchable city dropdown, validates and normalises Pakistani mobile numbers and adds cash on delivery (COD) controls. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

**Install:** download the [latest release](https://github.com/asimcreative/woocommerce-pk-checkout/releases/latest) zip and upload it under **Plugins → Add New → Upload Plugin**, or `git clone https://github.com/asimcreative/woocommerce-pk-checkout.git` into `wp-content/plugins`.

[![CI](https://github.com/asimcreative/woocommerce-pk-checkout/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/woocommerce-pk-checkout/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.4+](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/) [![WooCommerce 8.0+](https://img.shields.io/badge/WooCommerce-8.0%2B-96588a.svg)](https://woocommerce.com/) [![HPOS compatible](https://img.shields.io/badge/HPOS-compatible-success.svg)](#requirements)

![Classic checkout on a local test store (WordPress 7.2, WooCommerce 11.3): with Pakistan and Sindh selected, the Town / City field is a searchable dropdown and typing "Hy" lists Hyderabad and Tando Allahyar](docs/screenshot-city-dropdown.png)

Most Pakistani stores fight the same checkout problems: customers type "khi", "Karachi.", "karachi " and "KHI" for the same city, phone numbers arrive in five formats (and couriers reject half of them), and cash on delivery needs limits. This plugin fixes those on the classic WooCommerce checkout with no external services, no tracking and no custom database tables.

## Features

- **Province order.** Keeps WooCommerce's own Pakistan state list and codes (`PB`, `SD`, `KP`, `BA`, `IS`, `JK`, `GB`, `TA`) and only reorders it so Punjab, Sindh, Khyber Pakhtunkhwa and Balochistan come first instead of alphabetical order. Labels and codes are never changed, so existing orders are unaffected.
- **Searchable city dropdown.** When the country is Pakistan, the Town / City text box becomes a searchable dropdown (WooCommerce's bundled selectWoo) with 160+ bundled cities, optionally filtered by the selected province. Switching to another country restores the normal text box. Customers can still type an unlisted city unless you turn that off.
- **Pakistani mobile validation.** Accepts `03001234567`, `0300-1234567`, `+92 300 1234567`, `923001234567` and `00923001234567` (spaces, dashes, parentheses and dots are ignored) and saves the number in one consistent format: `+923001234567` or `03001234567`.
- **COD controls.** Minimum and maximum order total for COD, an optional COD fee with your own label, and hiding COD for selected cities.
- **Works on My Account → Addresses too** (city dropdown and phone validation).
- **HPOS compatible.** Declares compatibility with WooCommerce High-Performance Order Storage; it never queries order tables directly.
- **Filterable.** Every list and rule has a filter (see [Hooks](#hooks-and-filters)).
- Translation ready (`woocommerce-pk-checkout` text domain), no external requests, no tracking, clean uninstall.

## Screenshots

![WooCommerce, Settings, PK Checkout tab: province order, city dropdown, filter by province, other cities and Pakistani mobile number validation](docs/screenshot-settings.png)

Screenshots are from a local test store (WordPress 7.2, WooCommerce 11.3) with sample products and a test order.

## Requirements

| Requirement | Version |
| --- | --- |
| WordPress | 6.4 or later |
| WooCommerce | 8.0 or later |
| PHP | 7.4 or later (8.x supported) |
| Checkout | Classic checkout (`[woocommerce_checkout]` shortcode) for the full feature set. See [Block checkout](#block-checkout-support). |

## Installation

1. Download the latest release zip from the [GitHub repository](https://github.com/asimcreative/woocommerce-pk-checkout) (or clone it into `wp-content/plugins/woocommerce-pk-checkout`).
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, upload the zip and activate **PK Checkout for WooCommerce**.
3. Go to **WooCommerce → Settings → PK Checkout** and review the options. The defaults are safe: province ordering, city dropdown and phone validation are on; all COD rules are off until you fill them in.

The plugin has no Composer runtime dependencies; `composer install` is only needed for running tests.

## Configuration

All options live under **WooCommerce → Settings → PK Checkout**. Each is stored as its own option with the `pkwc_` prefix.

### Provinces and cities

| Setting | Option name | Default | What it does |
| --- | --- | --- | --- |
| Province order | `pkwc_reorder_states` | Enabled | Shows Punjab, Sindh, Khyber Pakhtunkhwa, Balochistan, Islamabad, Azad Kashmir, Gilgit Baltistan, FATA, in that order. Disable to keep WooCommerce's alphabetical order. |
| City dropdown | `pkwc_city_select` | Enabled | Turns Town / City into a searchable dropdown while the country is Pakistan. |
| Filter by province | `pkwc_city_filter_by_province` | Enabled | Only lists cities of the selected province. With no province selected, all cities are listed. |
| Other cities | `pkwc_city_allow_custom` | Enabled | Lets customers type a city that is not in the list. When disabled, checkout rejects cities outside the list (and, with province filtering on, cities outside the selected province). |

### Mobile number

| Setting | Option name | Default | What it does |
| --- | --- | --- | --- |
| Validate phone | `pkwc_phone_validation` | Enabled | Requires a valid Pakistani mobile number in the billing phone field. |
| When to validate | `pkwc_phone_scope` | Only when the address country is Pakistan | `pakistan`: validate only for Pakistani addresses. `always`: validate every order (for stores that only sell in Pakistan). |
| Save numbers as | `pkwc_phone_format` | International | `international` saves `+923001234567`, `local` saves `03001234567`, `as_entered` validates but keeps what the customer typed. |
| Shipping phone | `pkwc_phone_validate_shipping` | Enabled | Also validates the optional shipping phone field (only when your store shows it and the customer ships to a different address). |

Validation regex, applied after removing spaces, dashes (also the typographic ones), parentheses, dots and the invisible characters that come along when a number is copied from a contact card or a chat:

```
^(?:\+92|0092|92|0)(3\d{9})$
```

### Cash on delivery

COD rules apply to WooCommerce's built-in **Cash on delivery** gateway (`cod`). Leave a field empty to disable that rule.

| Setting | Option name | Default | What it does |
| --- | --- | --- | --- |
| Minimum order total | `pkwc_cod_min_total` | Empty | Hides COD when the order total is below this amount. |
| Maximum order total | `pkwc_cod_max_total` | Empty | Hides COD when the order total is above this amount. `0` or empty means no maximum. Saving a maximum below the minimum shows a warning, because COD would never be offered. |
| COD fee | `pkwc_cod_fee` | Empty | Fixed fee added to the order when the customer chooses COD. |
| COD fee label | `pkwc_cod_fee_label` | "Cash on delivery fee" | Label shown in the order totals. |
| Taxable fee | `pkwc_cod_fee_taxable` | Disabled | Applies your tax settings to the fee. |
| Hide COD in these cities | `pkwc_cod_blocked_cities` | None | COD is hidden when the delivery city (shipping city, or billing city when shipping to the billing address) matches one of these. Matching ignores case and extra spaces. |

**Order total** for the min / max rules means: items after discounts + shipping, including tax, **excluding fees**. The COD fee therefore never affects whether COD is offered. Change it with the `pkwc_cod_order_total` filter.

The rules are checked twice: when the payment methods are listed, and again on the server when the order is placed, so a stale checkout page cannot bypass them.

## Block checkout support

The classic checkout (`[woocommerce_checkout]` shortcode) is fully supported. The WooCommerce Checkout **block** works differently (React front end, Store API) and support is limited. The plugin declares itself not fully compatible with the Cart & Checkout blocks so WooCommerce can warn you in the editor.

| Feature | Classic checkout | Block checkout |
| --- | --- | --- |
| Province order | Yes | Uses the same filtered state list; the block may apply its own sorting. |
| City dropdown | Yes | No, the block keeps its plain text field. |
| Phone validation and normalisation | Yes, with inline checkout errors | Billing phone only, checked on the server when the order is placed (via `woocommerce_store_api_checkout_update_order_from_request`). Invalid numbers are rejected with an error message; there is no live validation while typing. |
| COD min / max and city rules | Yes | The rules run in `woocommerce_available_payment_gateways`, which WooCommerce also consults when a block checkout order is placed. Whether COD disappears from the block's list before the customer clicks "Place order" depends on your WooCommerce version and is not guaranteed. |
| COD fee | Yes | No. |

If you rely on the city dropdown or the COD fee, use the classic checkout. You can switch back by replacing the Checkout block with the `[woocommerce_checkout]` shortcode on your checkout page.

## Hooks and filters

All custom hooks use the `pkwc_` prefix.

| Filter | Arguments | Purpose |
| --- | --- | --- |
| `pkwc_cities` | `array $cities` (province code => list of city names) | Add, remove or replace cities. Output is cleaned (trimmed, de-duplicated, sorted). |
| `pkwc_states_order` | `string[] $order` | Preferred province order (WooCommerce state codes). Codes not listed keep their original order at the end. |
| `pkwc_pk_states` | `array $states` (code => label) | Final Pakistan state list after reordering. |
| `pkwc_phone_is_valid` | `bool $valid, string $value, string $field` | Override the validity check, e.g. to accept landlines. |
| `pkwc_normalized_phone` | `string $formatted, string $value, string $format` | Change the saved number. |
| `pkwc_phone_error_message` | `string $message, string $field` | Change the validation error (plain text). |
| `pkwc_cod_gateway_id` | `string $gateway_id` | Gateway the COD rules and fee apply to (default `cod`). |
| `pkwc_cod_order_total` | `float $total, WC_Cart $cart` | Total used for the min / max rules. |
| `pkwc_cod_is_available` | `bool $allowed, float $total, string $city` | Final say on whether COD is offered. |
| `pkwc_cod_fee_amount` | `float $fee, WC_Cart $cart` | Change the fee per cart (return `0` to skip it). |
| `pkwc_settings_fields` | `array $fields` | Add or change fields on the settings tab (WooCommerce settings API format). |

### Examples

Add a town and remove one:

```php
add_filter( 'pkwc_cities', function ( $cities ) {
	$cities['PB'][] = 'Kot Momin';
	$cities['SD']   = array_diff( $cities['SD'], array( 'Kashmore' ) );
	return $cities;
} );
```

Waive the COD fee above PKR 10,000:

```php
add_filter( 'pkwc_cod_fee_amount', function ( $fee, $cart ) {
	return (float) $cart->get_subtotal() >= 10000 ? 0 : $fee;
}, 10, 2 );
```

Accept Pakistani landlines too (no normalisation is applied to them):

```php
add_filter( 'pkwc_phone_is_valid', function ( $valid, $value ) {
	return $valid || (bool) preg_match( '/^0\d{9,10}$/', preg_replace( '/[\s\-().]+/', '', $value ) );
}, 10, 2 );
```

### WooCommerce hooks used

`woocommerce_states`, `woocommerce_checkout_posted_data`, `woocommerce_after_checkout_validation`, `woocommerce_process_myaccount_field_{billing|shipping}_phone`, `woocommerce_after_save_address_validation`, `woocommerce_store_api_checkout_update_order_from_request`, `woocommerce_available_payment_gateways`, `woocommerce_cart_calculate_fees`, `woocommerce_settings_tabs_array`, `woocommerce_settings_tabs_pk_checkout`, `woocommerce_update_options_pk_checkout`, `woocommerce_admin_settings_sanitize_option_{option}`, `before_woocommerce_init`.

## FAQ

### Is it free, and does it make any external requests or collect data?

It is free and open source under GPL-2.0-or-later, and it makes no external requests. Everything, including the city list, is bundled. There is no tracking, telemetry or remote call of any kind.

### Does it work with the WooCommerce Checkout block?

Partly. The classic checkout is fully supported. On the Checkout block, the province list and server-side billing phone validation work; the city dropdown and the COD fee do not. COD min/max and city rules are applied when the order is placed but may not hide COD in the block's list beforehand. See [Block checkout support](#block-checkout-support).

### Will this change my existing orders?

No. Orders are never modified. Province codes stay WooCommerce's codes, so old orders display exactly as before. Only new checkouts get the normalised phone number.

### A city is missing from the dropdown. What can I do?

Keep **Other cities** enabled so customers can type it, or add it with the `pkwc_cities` filter. Pull requests that add well-known cities (with the correct province) are welcome.

### Why are former FATA towns listed under Khyber Pakhtunkhwa?

FATA was merged into Khyber Pakhtunkhwa in 2018. WooCommerce still ships the `TA` (FATA) state code, so the plugin keeps it in the province list, but towns such as Parachinar, Khar, Miranshah and Wana are tagged `KP`. With province filtering on, choosing FATA lists all cities.

### Why did a customer who typed `+92 0300 1234567` get an error?

That number has an extra `0` after the country code, which is not a valid dialled format. The error message shows the accepted formats (`0300 1234567` or `+92 300 1234567`). If you prefer to accept it, use the `pkwc_phone_is_valid` and `pkwc_normalized_phone` filters.

### Which total do the COD minimum and maximum use?

Items after discounts plus shipping, including tax, excluding fees. See [Cash on delivery](#cash-on-delivery).

### Does the COD fee update when the customer switches payment method?

Yes, on the classic checkout the plugin refreshes the order review when the payment method changes.

### Does it work with the "Pay for order" page?

COD rules are not applied on the order-pay page because there is no cart there; the order was already created.

### Can I translate it?

Yes. The text domain is `woocommerce-pk-checkout`; place translation files in `wp-content/languages/plugins/` or the plugin's `languages/` folder.

### What happens on uninstall?

Deleting the plugin from the Plugins screen removes all `pkwc_` options (on every site of a multisite network). Orders are left untouched.

## Security notes

- Settings use the WooCommerce settings API: saving verifies the `woocommerce-settings` nonce, the screen requires the `manage_woocommerce` capability, and the save handler checks that capability again.
- Every setting has a sanitizer: amounts must be non-negative decimals, select values are whitelisted, blocked cities must exist in the city list, the fee label goes through `sanitize_text_field()`.
- Checkout input is validated on the server; the browser-side dropdown is a convenience, not a security control.
- Output is escaped (`esc_html`, `esc_url`, `wp_json_encode`); city names are inserted into the page with jQuery `.text()`, never as HTML.
- The My Account address form is read only after WooCommerce has verified its own nonce.
- No direct database queries, no custom tables, no file writes, no external HTTP requests, no tracking.

Found a security issue? Please report it privately via [GitHub security advisories](https://github.com/asimcreative/woocommerce-pk-checkout/security/advisories/new) rather than a public issue.

## Development

```bash
composer install
composer test     # PHPUnit: phone normalisation, city list integrity, province order, COD rules, uninstall
composer phpcs    # WordPress coding standards + PHP 7.4 compatibility
```

The framework-free logic lives in `src/Phone`, `src/Data` and `src/Cod` and is unit tested without WordPress. WordPress / WooCommerce integration lives in `src/Checkout` and `src/Admin`.

```
woocommerce-pk-checkout.php   Bootstrap, autoloader, feature compatibility
src/Plugin.php                Wires components together
src/Settings.php              Option names, defaults, accessors
src/Admin/SettingsTab.php     WooCommerce → Settings → PK Checkout
src/Checkout/StatesCities.php Province order, city dropdown, city validation
src/Checkout/PhoneValidation.php
src/Checkout/CodControls.php
src/Phone/PhoneNumber.php     Pure: mobile parsing and formatting
src/Data/Cities.php           Pure: bundled city list and lookups
src/Data/Provinces.php        Pure: province codes and ordering
src/Cod/CodRules.php          Pure: COD eligibility rules
assets/js/pk-checkout.js      City dropdown and live refresh
uninstall.php                 Removes options
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
