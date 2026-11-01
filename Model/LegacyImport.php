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

use Magento\Framework\App\ResourceConnection;

/** The only adapter allowed to know the previous vendor's attribute conventions. */
class LegacyImport implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(private ResourceConnection $resource, private Repository $repository) {}

    /** True when this store has the Laconica Suppliers product fields; otherwise the import is not offered. */
    public function available(): bool
    {
        $db = $this->resource->getConnection();
        return (bool)$db->fetchOne($db->select()->from($this->resource->getTableName('eav_attribute'), 'COUNT(*)')
            ->where('attribute_code IN (?)', ['glue_id', 'grout_id', 'spray_id']));
    }

    public function run(bool $apply = false): array
    {
        $db = $this->resource->getConnection();
        $kinds = ['glue' => 'Adhesive', 'grout' => 'Grout', 'spray' => 'Protective treatment'];
        $codes = [];
        foreach (array_keys($kinds) as $kind) {
            $codes[] = $kind . '_id'; $codes[] = 'flat_' . $kind . '_usage'; $codes[] = 'corner_' . $kind . '_usage';
        }
        $attributeTable = $this->resource->getTableName('eav_attribute');
        $entityType = (int)$db->fetchOne($db->select()->from($this->resource->getTableName('eav_entity_type'), 'entity_type_id')->where('entity_type_code = ?', 'catalog_product'));
        $attributes = $db->fetchPairs($db->select()->from($attributeTable, ['attribute_code', 'attribute_id'])->where('entity_type_id = ?', $entityType)->where('attribute_code IN (?)', $codes));
        $result = ['imported' => 0, 'existing' => 0, 'invalid' => 0, 'warnings' => 0, 'issues' => []];
        if (!$attributes) { return $result; }
        $values = $db->fetchAll($db->select()->from(['v' => $this->resource->getTableName('catalog_product_entity_varchar')], ['entity_id', 'store_id', 'value'])
            ->join(['a' => $attributeTable], 'a.attribute_id = v.attribute_id', ['attribute_code'])->where('a.attribute_id IN (?)', array_values($attributes)));
        $data = []; $sources = [];
        foreach ($values as $value) {
            $id = (int)$value['entity_id'];
            $data[$id][$value['attribute_code']][(int)$value['store_id']] = $value['value'];
            if (in_array($value['attribute_code'], ['glue_id', 'grout_id', 'spray_id'], true)) { $sources[$id] = true; }
        }
        $products = $db->fetchAssoc($db->select()->from($this->resource->getTableName('catalog_product_entity'), ['entity_id', 'sku', 'type_id', 'required_options']));
        $weights = [];
        foreach ($db->fetchAll($db->select()->from(['w' => $this->resource->getTableName('catalog_product_entity_decimal')], ['entity_id', 'store_id', 'value'])
            ->join(['a' => $attributeTable], 'a.attribute_id=w.attribute_id', [])
            ->where('a.entity_type_id = ?', $entityType)->where('a.attribute_code = ?', 'weight')) as $weight) {
            $weights[(int)$weight['entity_id']][(int)$weight['store_id']] = $weight['value'];
        }
        $installed = $db->isTableExists($this->repository->table('rule')) && $db->isTableExists($this->repository->table('type'));
        if ($apply && !$installed) { throw new \Magento\Framework\Exception\LocalizedException(__('Install the module before applying an import.')); }
        $existing = $installed ? $db->fetchPairs($db->select()->from($this->repository->table('rule'), [new \Zend_Db_Expr("CONCAT(rule_key, ':', store_id)"), 'rule_id'])) : [];
        $typeIds = $installed ? $db->fetchPairs($db->select()->from($this->repository->table('type'), ['code', 'type_id'])) : [];
        $changed = [];
        if ($apply) { $db->beginTransaction(); }
        try {
            foreach ($kinds as $kind => $label) {
                $typeCode = 'import_' . $kind;
                if (!isset($typeIds[$typeCode]) && $apply) {
                    $db->insert($this->repository->table('type'), ['code' => $typeCode, 'label' => $label, 'enabled' => 1, 'sort_order' => count($typeIds) * 10]);
                    $typeIds[$typeCode] = (int)$db->lastInsertId();
                }
                foreach (array_keys($sources) as $productId) {
                    $links = $data[$productId][$kind . '_id'] ?? [];
                    if (!$links || !isset($products[$productId])) { continue; }
                    $storeIds = array_keys($links);
                    $pending = [];
                    foreach ($storeIds as $storeId) {
                        $raw = trim((string)$links[$storeId]);
                        $enabled = $raw !== '' && $raw !== '0';
                        $target = $enabled ? $raw : trim((string)($links[0] ?? ''));
                        if (!$enabled && (!$storeId || !$target)) { continue; }
                        $key = 'legacy-' . $kind . '-' . $productId;
                        if (!ctype_digit($target) || !isset($products[(int)$target]) || (int)$target === $productId
                            || !in_array($products[(int)$target]['type_id'], ['simple', 'virtual'], true)
                            || $products[(int)$target]['required_options']) {
                            $result['invalid']++;
                            if (count($result['issues']) < 50) { $result['issues'][] = (string)__('Invalid product link: %1 / %2 / %3', $products[$productId]['sku'], $kind, $storeId); }
                            continue;
                        }
                        $flat = 'flat_' . $kind . '_usage'; $corner = 'corner_' . $kind . '_usage';
                        if (!isset($attributes[$flat]) && !isset($attributes[$corner])) {
                            $result['invalid']++;
                            if (count($result['issues']) < 50) { $result['issues'][] = (string)__('Missing consumption attributes: %1', $kind); }
                            continue;
                        }
                        $amount = $data[$productId][$flat][$storeId] ?? $data[$productId][$flat][0] ?? '';
                        if ($amount === '' || (is_numeric($amount) && (float)$amount === 0.0)) {
                            $amount = $data[$productId][$corner][$storeId] ?? $data[$productId][$corner][0] ?? '';
                        }
                        if ($enabled) {
                            try { Calculator::number($amount); }
                            catch (\InvalidArgumentException $e) {
                                $result['warnings']++;
                                if (count($result['issues']) < 50) { $result['issues'][] = (string)__('Review consumption: %1 / %2 / %3', $products[$productId]['sku'], $kind, $storeId); }
                            }
                            if ($kind !== 'spray') {
                                try { Calculator::number($weights[(int)$target][$storeId] ?? $weights[(int)$target][0] ?? ''); }
                                catch (\InvalidArgumentException $e) {
                                    $result['warnings']++;
                                    if (count($result['issues']) < 50) { $result['issues'][] = (string)__('Review pack content: %1 / %2', $products[(int)$target]['sku'], $storeId); }
                                }
                            }
                        }
                        $row = ['rule_key' => $key, 'source_product_id' => $productId, 'addon_product_id' => (int)$target,
                            'type_id' => $typeIds[$typeCode] ?? 0, 'store_id' => (int)$storeId, 'enabled' => $enabled ? 1 : 0,
                            'sort_order' => 0, 'label' => '', 'method' => $kind === 'spray' ? 'coverage' : 'consumption',
                            'amount' => 1, 'pack_size' => 1, 'factor' => 1,
                            'amount_attribute' => isset($attributes[$flat]) ? $flat : $corner,
                            'fallback_attribute' => isset($attributes[$flat], $attributes[$corner]) ? $corner : '',
                            'pack_attribute' => $kind === 'spray' ? '' : 'weight', 'factor_attribute' => '',
                            'basis_unit' => 'box', 'content_unit' => $kind === 'spray' ? 'unit' : 'kg',
                            'pack_label' => $kind === 'spray' ? 'bottle' : 'pack'];
                        $pending[(int)$storeId] = $row;
                    }
                    foreach ($pending as $storeId => $row) {
                        // A store row equal to the default adds nothing and would hide later edits of the default.
                        if ($storeId && isset($pending[0])
                            && array_diff_key($row, ['store_id' => 1]) == array_diff_key($pending[0], ['store_id' => 1])) { continue; }
                        if (isset($existing[$row['rule_key'] . ':' . $storeId])) { $result['existing']++; continue; }
                        if ($apply) { $db->insert($this->repository->table('rule'), $row); $changed[] = $productId; }
                        $result['imported']++;
                    }
                }
            }
            if ($apply) { $db->commit(); $this->repository->invalidate($changed); }
        } catch (\Throwable $e) {
            if ($apply) { $db->rollBack(); }
            throw $e;
        }
        return $result;
    }
}
