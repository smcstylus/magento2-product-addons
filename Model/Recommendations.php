<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Model;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Api\StockItemRepositoryInterface;
use Magento\CatalogInventory\Api\StockItemCriteriaInterfaceFactory;
use Magento\Store\Model\StoreManagerInterface;

class Recommendations
{
    public function __construct(
        private Repository $repository,
        private Calculator $calculator,
        private CollectionFactory $collections,
        private StoreManagerInterface $stores,
        private StockItemRepositoryInterface $stock,
        private StockItemCriteriaInterfaceFactory $stockCriteria
    ) {}

    public function forQuote(\Magento\Quote\Model\Quote $quote): array
    {
        $lines = []; $present = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $id = (int)$item->getProductId(); $childId = $id;
            foreach ($item->getChildren() ?: [] as $child) {
                if ($item->getProductType() === 'configurable') { $childId = (int)$child->getProductId(); break; }
            }
            $lines[] = ['product_id' => $childId, 'parent_id' => $id, 'qty' => (float)$item->getQty()];
            $present[$childId] = ($present[$childId] ?? 0) + (float)$item->getQty();
        }
        return $this->calculate($lines, (int)$quote->getStoreId(), $present, (int)$quote->getCustomerGroupId());
    }

    public function calculate(array $lines, int $storeId, array $present = [], ?int $groupId = null): array
    {
        if (count($lines) > 500) { return ['items' => [], 'issues' => [(string)__('This cart has too many items to calculate add-ons.')]]; }
        $ids = [];
        foreach ($lines as $line) { $ids[] = (int)$line['product_id']; $ids[] = (int)($line['parent_id'] ?? $line['product_id']); }
        $rows = $this->calculator->resolve($this->repository->rows($ids, $storeId), $storeId);
        if (!$rows) { return ['items' => [], 'issues' => []]; }
        $attributes = ['name', 'price', 'special_price', 'special_from_date', 'special_to_date',
            // every image role: the theme's view.xml decides which one cart_cross_sell_products uses (Porto: thumbnail)
            'tax_class_id', 'status', 'image', 'small_image', 'thumbnail', 'url_key', 'required_options'];
        foreach ($rows as $row) {
            $ids[] = (int)$row['addon_product_id'];
            foreach (['amount_attribute', 'fallback_attribute', 'pack_attribute', 'factor_attribute'] as $key) {
                if ($row[$key] !== '') { $attributes[] = $row[$key]; }
            }
        }
        $collection = $this->collections->create()->setStoreId($storeId)
            ->addIdFilter(array_unique($ids))->addAttributeToSelect(array_unique($attributes))->addWebsiteNamesToResult();
        if ($groupId !== null) {
            $collection->addPriceData($groupId, (int)$this->stores->getStore($storeId)->getWebsiteId());
        }
        $products = [];
        foreach ($collection as $product) { $products[(int)$product->getId()] = $product; }
        $bySource = [];
        foreach ($rows as $row) { $bySource[(int)$row['source_product_id']][] = $row; }
        $totals = []; $issues = []; $fixed = [];
        foreach ($lines as $line) {
            $childId = (int)$line['product_id']; $parentId = (int)($line['parent_id'] ?? $childId);
            $selected = $bySource[$childId] ?? [];
            $childTypes = array_column($selected, 'type_id');
            if ($parentId !== $childId) {
                foreach ($bySource[$parentId] ?? [] as $row) {
                    if (!in_array($row['type_id'], $childTypes)) { $selected[] = $row; }
                }
            }
            foreach ($selected as $row) {
                if (!$row['enabled'] || !$row['type_enabled']) { continue; }
                $source = $products[(int)$row['source_product_id']] ?? null;
                $addon = $products[(int)$row['addon_product_id']] ?? null;
                if (!$source || !$addon) { $issues[] = (string)__('An associated product is missing.'); continue; }
                if ((int)$addon->getStatus() !== 1
                    || !in_array($addon->getTypeId(), ['simple', 'virtual'], true)
                    || $addon->getRequiredOptions()
                    || !in_array((int)$this->stores->getStore($storeId)->getWebsiteId(), array_map('intval', $addon->getWebsiteIds()), true)) {
                    $issues[] = (string)__('An add-on is unavailable in this store.'); continue;
                }
                try {
                    $amount = $this->value($row, 'amount', 'amount_attribute', $source, $row['fallback_attribute']);
                    $pack = $row['method'] === 'consumption' ? $this->value($row, 'pack_size', 'pack_attribute', $addon) : 1.0;
                    $factor = $row['method'] !== 'fixed' ? $this->value($row, 'factor', 'factor_attribute', $source) : 1.0;
                    $qty = $this->calculator->required($row['method'], (float)$line['qty'], $amount, $pack, $factor);
                } catch (\InvalidArgumentException $e) {
                    $issues[] = (string)__('Association %1: %2', $row['rule_id'], __($e->getMessage())); continue;
                }
                $id = (int)$addon->getId();
                // A fixed association applies once per cart even across split quote lines.
                if ($row['method'] === 'fixed' && isset($fixed[$row['rule_key']])) { continue; }
                if ($row['method'] === 'fixed') { $fixed[$row['rule_key']] = true; }
                if (!isset($totals[$id])) {
                    $totals[$id] = ['product' => $addon, 'required' => 0, 'details' => [],
                        'label' => $row['label'] ?: $row['type_label'], 'pack_label' => $row['pack_label']];
                }
                $totals[$id]['required'] += $qty;
                $totals[$id]['details'][] = [
                    'source' => $source->getName(), 'source_sku' => $source->getSku(),
                    'source_qty' => (float)$line['qty'], 'method' => $row['method'], 'amount' => $amount,
                    'pack_size' => $pack, 'factor' => $factor, 'basis_unit' => $row['basis_unit'],
                    'content_unit' => $row['content_unit'], 'packs' => $qty
                ];
            }
        }
        $stockItems = [];
        if ($totals) {
            $criteria = $this->stockCriteria->create();
            $criteria->setProductsFilter(array_keys($totals));
            foreach ($this->stock->getList($criteria)->getItems() as $item) {
                $item->setStoreId($storeId);
                if ($groupId !== null) { $item->setCustomerGroupId($groupId); }
                $stockItems[(int)$item->getProductId()] = $item;
            }
        }
        foreach ($totals as $id => &$result) {
            $stock = $stockItems[$id] ?? null;
            if (!$stock || $result['required'] > Calculator::MAX_VALUE) {
                $issues[] = (string)__('An add-on has invalid stock or quantity settings.');
                unset($totals[$id]); continue;
            }
            $step = $stock->getEnableQtyIncrements() && (float)$stock->getQtyIncrements() > 0
                ? (float)$stock->getQtyIncrements() : ($stock->getIsQtyDecimal() ? 0.0001 : 1.0);
            $result['present'] = $present[$id] ?? 0;
            $result['qty'] = $this->calculator->missing($result['required'], $result['present'], $step, (float)$stock->getMinSaleQty());
            $max = (float)$stock->getMaxSaleQty();
            if ($max > 0 && $result['qty'] > $max) { $result['qty'] = $max; }
            $result['step'] = $step;
            $result['available'] = $result['product']->isSaleable() && ($stock->getIsInStock() || !$stock->getManageStock());
        }
        unset($result);
        return ['items' => $totals, 'issues' => array_values(array_unique($issues))];
    }

    private function value(array $row, string $numberKey, string $attributeKey, $product, string $fallback = ''): float
    {
        if ($row[$attributeKey] === '') { return Calculator::number($row[$numberKey]); }
        $value = $product->getData($row[$attributeKey]);
        if (($value === null || $value === '' || (is_numeric($value) && (float)$value === 0.0)) && $fallback !== '') {
            $value = $product->getData($fallback);
        }
        return Calculator::number($value ?? '');
    }
}
