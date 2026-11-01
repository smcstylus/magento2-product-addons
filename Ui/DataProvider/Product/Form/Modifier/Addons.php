<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Ui\DataProvider\Product\Form\Modifier;

/**
 * "Product Add-ons" section of the product form. Its value stays empty until the admin changes something,
 * so a product saved with the section untouched never reaches the save observer with data.
 */
class Addons extends \Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier
{
    public const RESOURCE = 'SMCstylus_ProductAddons::edit';

    public function __construct(
        private \Magento\Catalog\Model\Locator\LocatorInterface $locator,
        private \Magento\Framework\AuthorizationInterface $authorization,
        private \Magento\Framework\UrlInterface $urlBuilder,
        private \SMCstylus\ProductAddons\Model\Repository $repository,
        private \SMCstylus\ProductAddons\Model\Source\Store $stores,
        private \SMCstylus\ProductAddons\Model\Source\Method $methods
    ) {}

    public function modifyData(array $data)
    {
        return $data;
    }

    public function modifyMeta(array $meta)
    {
        if (!$this->authorization->isAllowed(self::RESOURCE)) { return $meta; }
        $productId = (int)$this->locator->getProduct()->getId();
        $stores = $this->stores->labels();
        $items = [];
        foreach ($productId ? $this->repository->forProduct($productId) : [] as $row) {
            $items[] = ['id' => (int)$row['rule_id'], 'addon' => $row['addon_sku'] . ' — ' . $row['addon_name'],
                'type' => $row['label'] ?: $row['type_label'], 'store' => $stores[(int)$row['store_id']] ?? $row['store_id'],
                'calculation' => $this->methods->summary($row), 'enabled' => (bool)$row['enabled'],
                'editUrl' => $this->urlBuilder->getUrl('smcproductaddons/manage/edit', ['id' => $row['rule_id']])];
        }
        $meta['smc_product_addons'] = [
            'arguments' => ['data' => ['config' => [
                'label' => __('SMCstylus Tools – Product Add-ons'), 'collapsible' => true, 'opened' => (bool)$items,
                'componentType' => \Magento\Ui\Component\Form\Fieldset::NAME, 'dataScope' => self::DATA_SCOPE_PRODUCT, 'sortOrder' => 145,
            ]]],
            'children' => ['smc_product_addons_field' => ['arguments' => ['data' => ['config' => [
                'componentType' => 'field', 'formElement' => 'input', 'dataType' => 'text', 'label' => '',
                'additionalClasses' => 'admin__field-wide',
                'component' => 'SMCstylus_ProductAddons/js/product-addons',
                'elementTmpl' => 'SMCstylus_ProductAddons/product-addons',
                'dataScope' => 'smc_product_addons',
                'items' => $items,
                'types' => array_map(static fn($t) => ['value' => (int)$t['type_id'], 'label' => $t['label']], $this->repository->types()),
                'stores' => array_map(static fn($id, $label) => ['value' => $id, 'label' => $label], array_keys($stores), $stores),
                'searchUrl' => $this->urlBuilder->getUrl('smcproductaddons/manage/search', ['addons' => 1]),
                'listUrl' => $this->urlBuilder->getUrl('smcproductaddons/manage/index'),
                'texts' => [
                    'none' => __('This product has no add-ons yet.'),
                    'addon' => __('Add-on'), 'type' => __('Type'), 'store' => __('Store View'), 'calculation' => __('Calculation'),
                    'enabled' => __('Enabled'), 'remove' => __('Remove'), 'edit' => __('Edit'), 'add' => __('Add'),
                    'search' => __('Add an add-on: type a name or SKU'), 'noResults' => __('No matching products.'),
                    'pending' => __('New, saved with the product'),
                    'hint' => __('Changes are saved with the product. A new add-on copies the calculation of the latest add-on of the same type; Edit opens the full form. Values read from product attributes are edited in those attributes.'),
                ],
            ]]]]],
        ];
        return $meta;
    }
}
