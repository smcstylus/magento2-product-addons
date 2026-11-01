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

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

class RuleValidator
{
    private ?array $attributeOptions = null;
    public function __construct(
        private ProductRepositoryInterface $products,
        private CollectionFactory $attributes,
        private StoreManagerInterface $stores,
        private Repository $repository
    ) {}

    public function attributes(): array
    {
        if ($this->attributeOptions !== null) { return $this->attributeOptions; }
        $result = [];
        foreach ($this->attributes->create()->addFieldToFilter('backend_type', ['in' => ['decimal', 'int', 'varchar']])
            ->addFieldToFilter('frontend_input', ['in' => ['text', 'price', 'weight']]) as $attribute) {
            $result[$attribute->getAttributeCode()] = $attribute->getFrontendLabel() ?: $attribute->getAttributeCode();
        }
        asort($result);
        return $this->attributeOptions = $result;
    }

    public function validate(array $input, ?array $importTypeIds = null): array
    {
        $storeId = filter_var($input['store_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($storeId === false || $storeId < 0) { throw new LocalizedException(__('Select a valid store view.')); }
        $this->stores->getStore($storeId);
        $source = $this->products->get(trim($this->scalar($input, 'source_sku')), false, $storeId);
        $addon = $this->products->get(trim($this->scalar($input, 'addon_sku')), false, $storeId);
        if ($source->getId() === $addon->getId()) { throw new LocalizedException(__('A product cannot recommend itself.')); }
        if (!in_array($addon->getTypeId(), ['simple', 'virtual'], true) || $addon->getRequiredOptions()) {
            throw new LocalizedException(__('Choose a simple or virtual add-on without required options.'));
        }
        $typeId = filter_var($input['type_id'] ?? 0, FILTER_VALIDATE_INT);
        $typeIds = $importTypeIds ?? array_column($this->repository->types(), 'type_id');
        if (!in_array($typeId, array_map('intval', $typeIds), true)) {
            throw new LocalizedException(__('Select an existing add-on type.'));
        }
        $method = $this->scalar($input, 'method');
        if (!in_array($method, Calculator::METHODS, true)) { throw new LocalizedException(__('Select a supported calculation method.')); }
        $data = [
            'source_product_id' => (int)$source->getId(), 'addon_product_id' => (int)$addon->getId(),
            'type_id' => $typeId, 'store_id' => $storeId, 'enabled' => !empty($input['enabled']) ? 1 : 0,
            'sort_order' => max(0, min(9999, (int)$this->scalar($input, 'sort_order'))), 'method' => $method
        ];
        try {
            foreach (['amount', 'pack_size', 'factor'] as $key) {
                $data[$key] = Calculator::number($input[$key] ?? 1);
            }
        } catch (\InvalidArgumentException $e) { throw new LocalizedException(__($e->getMessage())); }
        $attributes = $this->attributes();
        foreach (['amount_attribute', 'fallback_attribute', 'pack_attribute', 'factor_attribute'] as $key) {
            $value = trim($this->scalar($input, $key));
            if ($value !== '' && !isset($attributes[$value])) { throw new LocalizedException(__('Select a supported numeric product attribute.')); }
            $data[$key] = $value;
        }
        foreach (['label' => 80, 'basis_unit' => 40, 'content_unit' => 40, 'pack_label' => 40] as $key => $limit) {
            $value = trim($this->scalar($input, $key));
            if (($key !== 'label' && $value === '') || mb_strlen($value) > $limit || preg_match('/[<>\x00-\x1F]/u', $value)) {
                throw new LocalizedException(__('Enter valid plain-text labels and units.'));
            }
            $data[$key] = $value;
        }
        return $data;
    }

    private function scalar(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value) && !is_numeric($value)) { throw new LocalizedException(__('Invalid field value.')); }
        return (string)$value;
    }
}
