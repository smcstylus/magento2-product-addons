<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Block\Adminhtml;

class Help extends \SMCstylus\MainCore\Block\Adminhtml\AbstractHelp
{
    public function getModuleSystemName(): string { return 'SMCstylus_ProductAddons'; }
    public function getIconClass(): string { return 'ri-shopping-basket-2-line'; }
    public function getConfigUrl(): ?string { return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_product_addons']); }
    public function getAboutUrl(): ?string { return $this->getUrl('smcproductaddons/about/index'); }

    public function getDocSections(): array
    {
        return [
            ['id' => 'overview', 'title' => (string)__('1. Overview'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('Product Add-ons recommends the supplies a product needs (adhesive, grout, protective treatment, tools) and calculates how many packs to buy. Customers see the add-ons on the product page and can add them from the cart in one step.')],
                ['type' => 'p', 'text' => (string)__('The menu is SMCstylus Tools > Product Add-ons: Associations, Add-on types, Import / Export, Test calculation, Settings, Help and About. Each product also has a Product Add-ons section on its edit page.')],
            ]],
            ['id' => 'product', 'title' => (string)__('2. On the product: the Product Add-ons section'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('Open a product in Catalog > Products. The Product Add-ons section lists the add-ons of that product for every store view. Untick Enabled to pause one, press Remove to delete it, or search an add-on, pick its type and store view and press Add. Changes are saved with the product.')],
                ['type' => 'p', 'text' => (string)__('A new add-on copies the calculation settings of the latest association of the same type (method, attributes and units), so a new adhesive is calculated like the existing adhesives. Use Edit to open the full form when one product needs different settings.')],
                ['type' => 'note', 'text' => (string)__('When an association reads its amount from a product attribute, the value itself is edited in that attribute on the same product page.')],
            ]],
            ['id' => 'associations', 'title' => (string)__('3. Associations: the list and the form'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('The list shows every association: product, type, add-on, store view, calculation and status. Search, filters, sorting and the mass actions Enable, Disable and Delete work on the selected rows, or on every row that matches the search when you choose Select All.')],
                ['type' => 'ul', 'items' => [
                    (string)__('Product and Add-on product: search by name or SKU. Add-ons must be simple or virtual products without required options; a product cannot recommend itself.'),
                    (string)__('Or several products: enter up to 100 source SKUs, one per line, to apply the same setup to all of them. All rows are validated; a failure cancels the entire save. Duplicate associations are rejected.'),
                    (string)__('Label replaces the type name on the storefront for one association. Sort order controls display priority.'),
                ]],
            ]],
            ['id' => 'stores', 'title' => (string)__('4. Store views and variants'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('All Store Views is the default. To create a store override, edit the existing association and select a store view. The stable association key is kept. Disable an override to hide that association in that store; delete the override to restore inheritance.')],
                ['type' => 'p', 'text' => (string)__('Store overrides must keep the same source product. Create a new association to change it.')],
                ['type' => 'p', 'text' => (string)__('For configurable products, associations on the selected child take priority over parent associations of the same type. A disabled child association also blocks that parent type. Parent rules use parent attributes; child rules use child attributes.')],
            ]],
            ['id' => 'calculation', 'title' => (string)__('5. Calculation methods'), 'blocks' => [
                ['type' => 'table', 'head' => [(string)__('Method'), (string)__('Formula'), (string)__('Example')], 'rows' => [
                    [(string)__('Consumption per unit'), (string)__('quantity × factor × consumption ÷ pack content'), (string)__('12 boxes × 1 × 3 kg ÷ 25 kg = 1.44 packs; buy 2.')],
                    [(string)__('Coverage per pack'), (string)__('quantity × factor ÷ coverage'), (string)__('12 boxes ÷ 8 boxes per bottle = 1.5 bottles; buy 2.')],
                    [(string)__('Fixed quantity'), (string)__('one requirement per association, once per cart'), (string)__('Recommend one tool for a source product, regardless of its quantity. Different source associations are combined.')],
                ]],
                ['type' => 'p', 'text' => (string)__('Requirements for the same add-on are added together before rounding. Quantities already in the cart are subtracted. Sales increments and minimum order quantities are respected; Magento performs the final stock, quantity and price checks.')],
                ['type' => 'p', 'text' => (string)__('You can enter values directly or select product attributes. Amount and conversion factor come from the source product; pack content comes from the add-on. Shipping weight is not automatically treated as pack content. Choose compatible units explicitly.')],
                ['type' => 'p', 'text' => (string)__('The optional fallback attribute is used only when the main amount is empty or zero. It is useful when flat and corner products store consumption in different shared attributes.')],
                ['type' => 'p', 'text' => (string)__('Values must be positive decimals, at most 1,000,000, with up to six decimal places. Both decimal dot and comma are accepted. Empty or invalid attribute values produce a warning instead of a guessed quantity.')],
                ['type' => 'p', 'text' => (string)__('Test calculation shows the result for a product, quantity and store view using the saved associations. It does not change any cart.')],
            ]],
            ['id' => 'types', 'title' => (string)__('6. Add-on types'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('Types group the add-ons, for example adhesive, grout or protective treatment. Disabling a type hides all its associations without deleting them.')],
            ]],
            ['id' => 'import', 'title' => (string)__('7. Import / Export and migration'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('JSON exports identify products by SKU and stores by code. Imports accept only this format, up to 2 MB, 5,000 associations and 200 types. They add missing associations; they do not overwrite existing ones. Preview does not write to the database. An invalid row cancels the complete applied import.')],
                ['type' => 'p', 'text' => (string)__('Optional, shown only when the store has the Laconica Suppliers fields: the import reads grout_id, glue_id and spray_id with the shared flat/corner consumption attributes. It creates one association per product and type, and a store view row only where that store view really differs. Imported consumption rules use weight as the historical pack content; review this where shipping weight differs from the actual contents.')],
                ['type' => 'p', 'text' => (string)__('The importer never disables or deletes the previous extension, its attributes or its values. Repeating an import skips existing association keys and keeps subsequent edits.')],
                ['type' => 'warn', 'text' => (string)__('Back up the database before installing or importing, and again after a verified import, before switching the storefront. Exports are not a replacement for database backups.')],
            ]],
            ['id' => 'storefront', 'title' => (string)__('8. Storefront'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('The product page shows the add-ons with their average usage. The cart shows the recommended add-ons for the whole cart: customers can inspect the calculation, adjust quantities, add one recommendation or add the selected ones. One failed item cancels the selected multi-add operation.')],
                ['type' => 'h3', 'text' => (string)__('The table on the product page')],
                ['type' => 'p', 'text' => (string)__('Without a tab manager the module adds its own product tab with the table. When a tab manager decides the tabs (for example SMCstylus Tab Manager), put this directive in the content of the tab that should show the table, once for each store view:')],
                ['type' => 'code', 'text' => '{{block class="SMCstylus\\ProductAddons\\Block\\Product"}}'],
                ['type' => 'note', 'text' => (string)__('Remove any hand-made consumption table from that tab at the same time, or the information is shown twice. While the module is disabled the directive shows nothing, so make this change when you switch the module on.')],
                ['type' => 'p', 'text' => (string)__('Enable Product Add-ons in Settings, per store view if you want a gradual rollout. While it is disabled nothing is shown and no extra script or style is loaded. Disable the previous recommendation extension only after verification and backup.')],
                ['type' => 'p', 'text' => (string)__('If no recommendation appears, check module settings for the current store, association and type status, store overrides, source quantities, product website assignment and available stock.')],
            ]],
            ['id' => 'security', 'title' => (string)__('9. Security and permissions'), 'blocks' => [
                ['type' => 'table', 'head' => [(string)__('Permission'), (string)__('Allows')], 'rows' => [
                    [(string)__('View associations'), (string)__('The list, the form in read-only mode and Test calculation.')],
                    [(string)__('Edit associations'), (string)__('Saving, deleting, mass actions and the Product Add-ons section on the product page.')],
                    [(string)__('Manage types'), (string)__('The Add-on types page.')],
                    [(string)__('Import and export'), (string)__('The Import / Export page.')],
                    [(string)__('Settings'), (string)__('The settings page.')],
                ]],
                ['type' => 'p', 'text' => (string)__('Changes require POST and the Magento form key. Product eligibility and quantities are checked on the server; no submitted price or arbitrary product ID is trusted. Association changes clean the affected product pages from the cache automatically.')],
            ]],
        ];
    }
}
