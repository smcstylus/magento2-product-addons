# Changelog

All notable changes to this project are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.0.2] - 2026-11-04

### Fixed
- Cart add-ons showed the placeholder picture instead of the product photo with themes whose `cart_cross_sell_products` image is the thumbnail (Porto): only `small_image` was loaded. All image roles (image, small_image, thumbnail) are loaded now, so the theme's choice always finds its picture.

## [1.0.1] - 2026-11-01

### Changed
- The product edit section is labelled "SMCstylus Tools – Product Add-ons", like the other SMCstylus product sections.

## [1.0.0] - 2026-11-01

### Added
- First public release, under the MIT licence. Needs SMCstylus Main Core 1.12.0 or later.
