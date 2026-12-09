# Changelog

All notable changes to this project are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.1.1] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.

## [1.1.0] - 2026-11-14

### Added

- Admin: a tab bar at the top of every page of the module, with the same entries as its menu and in the same order (also on its Settings page in Stores > Configuration). The current page is marked, and an admin only sees the tabs of the pages their role may open.
- Requires SMCstylus_MainCore 1.30.5 or later (the tab bar, with the page buttons on the same row).

## [1.0.2] - 2026-11-04

### Fixed
- Cart add-ons showed the placeholder picture instead of the product photo with themes whose `cart_cross_sell_products` image is the thumbnail (Porto): only `small_image` was loaded. All image roles (image, small_image, thumbnail) are loaded now, so the theme's choice always finds its picture.

## [1.0.1] - 2026-11-01

### Changed
- The product edit section is labelled "SMCstylus Tools – Product Add-ons", like the other SMCstylus product sections.

## [1.0.0] - 2026-11-01

### Added
- First public release, under the MIT licence. Needs SMCstylus Main Core 1.12.0 or later.
