<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Product Add-ons

**The supplies a product needs, with the quantities worked out: adhesive, grout, protective treatment or tools recommended on the product page and added from the cart in one step, for Magento 2.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.3-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[Why](#why) · [What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Configuration](#configuration)

<br>

<a href="media/readme/associations.png"><img src="media/readme/associations.png" alt="The Associations grid filtered on one demo tile: three add-ons with type, store view, calculation method, formula, status and row actions" width="900"></a>

<sub>The Associations grid: one tile and its adhesive, grout and protective spray (demo store).</sub>

</div>

---

## Why

Many products need something else to be used: tiles need adhesive and grout, paint needs primer, a device needs batteries. Customers rarely know how many packs to buy. Product Add-ons links each product to its supplies, calculates the packs from the cart quantity and the product's own consumption values, subtracts what is already in the cart, rounds to the sales unit and lets the customer add everything with one button.

## What it does

| | |
| --- | --- |
| **Associations** | A product recommends add-on products by type (adhesive, grout, treatment…), for all store views or with a store view override. Edited in a native grid and form, or directly on the product edit page. |
| **Calculated quantities** | Consumption per unit, coverage per pack or a fixed quantity. Values typed in, or read from your own product attributes, with a fallback attribute. Requirements of the whole cart are combined before rounding. |
| **Cart** | A private, uncached block lists the recommended add-ons with prices, the formula and an editable quantity. One add-on or the selection is added in one transaction: if one item fails, nothing is added. |
| **Product page** | A table of the add-ons and their average usage, cached and cleaned automatically when an association changes. |
| **Import / Export** | Portable JSON (products by SKU, store views by code), preview before writing, never overwrites. An optional, repeat-safe import from Laconica Suppliers, offered only when its fields exist. |

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15)
- PHP 8.1 – 8.3 (tested on 8.1)
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.30.5 or later
- Magento's catalog, checkout and catalog inventory modules, which ship with Magento

## Install

```bash
composer require smcstylus/module-product-addons
bin/magento module:enable SMCstylus_ProductAddons
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento setup:static-content:deploy <your locales>   # production mode
bin/magento cache:flush
```

**Update:** `composer update smcstylus/module-product-addons`, then `bin/magento setup:upgrade`, `setup:di:compile` and `setup:static-content:deploy` (production mode) and `cache:flush`.

The storefront part is off after installation. Then:

1. **SMCstylus Tools → Product Add-ons → Add-on types**: create the types you need.
2. Add associations in **Associations**, on the product edit page, or with **Import / Export**.
3. Check a few products in **Test calculation**.
4. Switch it on in **Settings**, for one store view first if you like.

Optional, coming from the Laconica Suppliers extension: back up the database, run **Import / Export → Laconica Suppliers → Preview import**, then **Import missing associations**, compare a few carts, back up again, and only then enable this module and disable the old one. Never uninstall the old module to switch: its product attributes are shared.

## Features

### Associations

<a href="media/readme/edit.png"><img src="media/readme/edit.png" alt="The association form: product, add-on, type, store view, label, sort order, calculation method, attributes and units" width="480"></a>

<sub>The association form (demo store).</sub>

The grid lists every association with product, type, add-on, store view, calculation and status, with keyword search, filters, sorting and the mass actions Enable, Disable and Delete. The form edits one association, or applies the same setup to up to 100 products at once. Add-ons must be simple or virtual products without required options, and a product cannot recommend itself.

**All Store Views** is the default. Choosing a store view on an existing association saves an override for that store only; a disabled override hides the add-on there, deleting it restores the default. For configurable products, the selected variant's associations win over the parent's for the same type.

### On the product

<a href="media/readme/product-section.png"><img src="media/readme/product-section.png" alt="The Product Add-ons section of a product edit page with three add-ons, their calculation, an Enabled switch, Edit and Remove, and the row to add an add-on" width="900"></a>

<sub>The Product Add-ons section on the product edit page (demo store).</sub>

The product edit page has a **Product Add-ons** section listing the product's add-ons in every store view: switch one off, remove it, or search an add-on, pick its type and store view and add it. Changes are saved with the product, in their own transaction: a problem with the add-ons never blocks the product save, it is shown as a warning. A new add-on copies the calculation settings of the latest association of the same type, so a new adhesive is calculated like the existing ones.

### Calculation

<a href="media/readme/test.png"><img src="media/readme/test.png" alt="Test calculation for 12 boxes of a demo tile: 1.44 adhesive becomes 2 bags, 1.2 grout becomes 2 bags, 1.5 spray becomes 2 bottles, each with its formula" width="900"></a>

<sub>Test calculation: what the cart would recommend for 12 boxes, with the formula of each add-on (demo store).</sub>

| Method | Requirement |
| --- | --- |
| Consumption per unit | quantity × factor × consumption ÷ pack content |
| Coverage per pack | quantity × factor ÷ coverage |
| Fixed quantity | the amount, once per association per cart |

Requirements for the same add-on are added up, the quantity already in the cart is subtracted, and the result is rounded up to the sales increment and the minimum and maximum sale quantity. Values are positive decimals up to 1,000,000 with six decimals; an empty or invalid attribute value gives a warning, never a guessed quantity. Shipping weight is not pack content unless you choose it.

### Import and export

The JSON export holds every type and association. An import accepts only that format (2 MB, 5,000 associations, 200 types), shows a preview first and only adds what is missing. Only when the store has the Laconica Suppliers fields, its import reads `glue_id`, `grout_id` and `spray_id` with the shared flat/corner consumption attributes, creates one association per product and type, and a store view row only where that store view really differs.

## Configuration

Stores → Configuration → SMCstylus → Product Add-ons.

| Setting | Default |
| --- | --- |
| Enable Product Add-ons (per store view) | No |
| Cart heading | empty: the translated "Complete your order" |

While it is disabled the storefront shows nothing and loads no extra script or style.

## What it does not do

It does not calculate bundle components, does not convert between units (a label never changes a number), and does not trust a price or product submitted by the browser: everything is recalculated on the server and checked by Magento's own cart. Without a tab manager the product page table appears in its own product tab. With a tab manager, put `{{block class="SMCstylus\ProductAddons\Block\Product"}}` in the tab content for each store view and remove any hand-made consumption table there.

## Uninstall

```bash
bin/magento module:disable SMCstylus_ProductAddons
composer remove smcstylus/module-product-addons
bin/magento setup:upgrade
```

Left behind: the tables `smcstylus_product_addon_type` and `smcstylus_product_addon_rule` and the settings under `smc_product_addons/*`. Product attributes are never touched.

## Where things are

- **SMCstylus Tools → Product Add-ons** — Associations, Add-on types, Import / Export, Test calculation, Settings, Help, About
- **Catalog → Products → edit a product → Product Add-ons**
- **Stores → Configuration → SMCstylus → Product Add-ons**
- Storefront routes: `/smcaddons/cart/add` (POST) and `/smcaddons/cart/recommendations` (private). Exclude `/smcaddons/` from a country redirect (GeoIP).

## Links

- Repository: <https://github.com/smcstylus/magento2-product-addons>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-product-addons/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-product-addons>

## License

MIT. See [LICENSE](LICENSE).

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
