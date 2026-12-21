# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-21

### Added

- A warning on the settings tab when the saved COD minimum is higher than the maximum. Cash on delivery was then hidden for every order without any hint why.

### Fixed

- COD minimum and maximum order totals are inclusive again when the summed cart total carries floating-point noise (for example 278.47 + 47.34 tax + 674.19 shipping adding up to 1000.0000000000001), which used to hide cash on delivery at exactly the maximum or minimum.
- Mobile numbers pasted from a contact card, chat or PDF are accepted when they carry characters the customer cannot see, such as text direction marks or zero-width spaces, or an en dash or non-breaking hyphen instead of "-". They were rejected as invalid although they looked right.

## [1.0.0] - 2026-12-16

### Added

- Province ordering for Pakistan on top of WooCommerce's own state list and codes (`woocommerce_states`), with `pkwc_states_order` and `pkwc_pk_states` filters.
- Searchable city dropdown (selectWoo) on the classic checkout and My Account address forms, with 164 bundled cities tagged by province, optional filtering by province, optional free-text cities and the `pkwc_cities` filter.
- Server-side city validation when free-text cities are disabled.
- Pakistani mobile number validation and normalisation to `+923001234567` or `03001234567` on checkout, My Account addresses and (billing phone only) the Checkout block via the Store API.
- Cash on delivery controls: minimum and maximum order total, optional (taxable) COD fee with custom label, hiding COD for selected cities, and a final server-side check when the order is placed.
- Settings tab under WooCommerce → Settings → PK Checkout.
- HPOS compatibility declaration.
- PHPUnit tests for phone normalisation, city list integrity, province ordering, COD rules and uninstall cleanup.

[1.1.0]: https://github.com/asimcreative/woocommerce-pk-checkout/releases/tag/v1.1.0
[1.0.0]: https://github.com/asimcreative/woocommerce-pk-checkout/releases/tag/v1.0.0
