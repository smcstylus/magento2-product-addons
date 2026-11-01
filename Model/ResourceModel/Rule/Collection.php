<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Model\ResourceModel\Rule;

/** Associations grid rows: SKUs, default-scope names and type labels come from joins in one query. */
class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /** Grid field => SQL expression, used for filters, search and sorting. */
    private const FIELDS = [
        'rule_id' => 'main_table.rule_id', 'source_sku' => 'sp.sku', 'source_name' => 'sn.value',
        'addon_sku' => 'ap.sku', 'addon_name' => 'an.value', 'type_id' => 'main_table.type_id',
        'store_id' => 'main_table.store_id', 'method' => 'main_table.method', 'enabled' => 'main_table.enabled',
        'source_product_id' => 'main_table.source_product_id',
    ];

    protected $_idFieldName = 'rule_id';

    protected function _construct()
    {
        $this->_init(\Magento\Framework\DataObject::class, \SMCstylus\ProductAddons\Model\ResourceModel\Rule::class);
    }

    protected function _initSelect()
    {
        parent::_initSelect();
        $name = '(SELECT a.attribute_id FROM ' . $this->getTable('eav_attribute') . ' a JOIN ' . $this->getTable('eav_entity_type')
            . " t ON t.entity_type_id = a.entity_type_id WHERE t.entity_type_code = 'catalog_product' AND a.attribute_code = 'name')";
        $product = $this->getTable('catalog_product_entity');
        $varchar = $this->getTable('catalog_product_entity_varchar');
        $this->getSelect()
            ->join(['sp' => $product], 'sp.entity_id = main_table.source_product_id', ['source_sku' => 'sku'])
            ->join(['ap' => $product], 'ap.entity_id = main_table.addon_product_id', ['addon_sku' => 'sku'])
            ->join(['t' => $this->getTable('smcstylus_product_addon_type')], 't.type_id = main_table.type_id', ['type_label' => 'label'])
            ->joinLeft(['sn' => $varchar], "sn.entity_id = sp.entity_id AND sn.store_id = 0 AND sn.attribute_id = $name", ['source_name' => 'value'])
            ->joinLeft(['an' => $varchar], "an.entity_id = ap.entity_id AND an.store_id = 0 AND an.attribute_id = $name", ['addon_name' => 'value']);
        foreach (self::FIELDS as $field => $expression) {
            $this->addFilterToMap($field, $expression);
        }
        return $this;
    }

    /** Full-text box: source or add-on SKU or name contains the text. */
    public function searchText(string $text): self
    {
        $like = '%' . addcslashes(mb_substr(trim($text, " \t%"), 0, 80), '%_\\') . '%';
        $db = $this->getConnection();
        $this->getSelect()->where(implode(' OR ', array_map(static fn($column) => $db->quoteInto($column . ' LIKE ?', $like),
            ['sp.sku', 'ap.sku', 'sn.value', 'an.value'])));
        return $this;
    }

    /** The grid's own filters (also used to resolve "select all" in mass actions). */
    public function applyFilters(array $filters): self
    {
        foreach ($filters as $field => $value) {
            if (!is_scalar($value) || $value === '') { continue; }
            if ($field === 'fulltext') {
                $this->searchText((string)$value);
            } elseif (in_array($field, ['source_sku', 'source_name', 'addon_sku', 'addon_name'], true)) {
                $this->addFieldToFilter($field, ['like' => '%' . addcslashes(trim((string)$value, '%'), '%_\\') . '%']);
            } elseif (in_array($field, ['type_id', 'store_id', 'method', 'enabled', 'source_product_id'], true)) {
                $this->addFieldToFilter($field, ['eq' => (string)$value]);
            }
        }
        return $this;
    }

    public function setOrder($field, $direction = self::SORT_ORDER_DESC)
    {
        return isset(self::FIELDS[$field]) ? parent::setOrder(self::FIELDS[$field], $direction) : $this;
    }
}
