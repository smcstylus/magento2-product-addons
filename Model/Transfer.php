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
use Magento\Framework\Exception\LocalizedException;

class Transfer
{
    public const MAX_BYTES = 2097152;
    public const MAX_RULES = 5000;
    public function __construct(private ResourceConnection $resource, private Repository $repository, private RuleValidator $validator) {}

    public function export(): string
    {
        $db = $this->repository->db();
        $rows = $db->fetchAll($db->select()->from(['r' => $this->repository->table('rule')])
            ->join(['s' => $this->resource->getTableName('catalog_product_entity')], 's.entity_id = r.source_product_id', ['source_sku' => 'sku'])
            ->join(['a' => $this->resource->getTableName('catalog_product_entity')], 'a.entity_id = r.addon_product_id', ['addon_sku' => 'sku'])
            ->join(['t' => $this->repository->table('type')], 't.type_id = r.type_id', ['type_code' => 'code'])
            ->join(['v' => $this->resource->getTableName('store')], 'v.store_id = r.store_id', ['store_code' => 'code']));
        foreach ($rows as &$row) { unset($row['rule_id'], $row['source_product_id'], $row['addon_product_id'], $row['type_id'], $row['store_id']); }
        unset($row);
        $types = $this->repository->types();
        foreach ($types as &$type) { unset($type['type_id']); }
        return json_encode(['format' => 'smc-product-addons-1', 'types' => $types, 'rules' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function import(string $json, bool $apply): array
    {
        if (strlen($json) > self::MAX_BYTES) { throw new LocalizedException(__('The import file exceeds 2 MB.')); }
        try { $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw new LocalizedException(__('Upload a valid Product Add-ons JSON export.')); }
        if (!is_array($data) || ($data['format'] ?? '') !== 'smc-product-addons-1'
            || !is_array($data['rules'] ?? null) || !is_array($data['types'] ?? null)
            || count($data['rules']) > self::MAX_RULES || count($data['types']) > 200) {
            throw new LocalizedException(__('Invalid import format or too many associations.'));
        }
        $db = $this->repository->db();
        $existing = []; $sources = []; $relations = [];
        foreach ($db->fetchAll($db->select()->from($this->repository->table('rule'),
            ['rule_key', 'store_id', 'source_product_id', 'addon_product_id', 'type_id'])) as $row) {
            $existing[$row['rule_key'] . ':' . $row['store_id']] = true;
            $sources[$row['rule_key']] = (int)$row['source_product_id'];
            $relations[implode(':', [$row['source_product_id'], $row['addon_product_id'], $row['type_id'], $row['store_id']])] = true;
        }
        // Codes are unique case-insensitively in MySQL, so they are compared the same way here.
        $typeIds = array_change_key_case($db->fetchPairs($db->select()->from($this->repository->table('type'), ['code', 'type_id'])));
        $stores = $db->fetchPairs($db->select()->from($this->resource->getTableName('store'), ['code', 'store_id']));
        $result = ['imported' => 0, 'existing' => 0];
        if ($apply) { $db->beginTransaction(); }
        try {
            foreach ($data['types'] as $type) {
                if (!is_array($type) || !is_string($type['code'] ?? null) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $type['code'])) {
                    throw new LocalizedException(__('Invalid type code.'));
                }
                if (!isset($typeIds[strtolower($type['code'])])) {
                    // Uploaded identifiers must never turn an insert into an update.
                    $clean = $this->repository->typeData($type);
                    $id = -count($typeIds) - 1;
                    if ($apply) {
                        $id = $this->repository->type($clean);
                        $db->update($this->repository->table('type'), ['code' => $type['code']], ['type_id = ?' => $id]);
                    }
                    $typeIds[strtolower($type['code'])] = $id;
                }
            }
            foreach ($data['rules'] as $input) {
                if (!is_array($input) || !is_string($input['rule_key'] ?? null)
                    || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $input['rule_key'])
                    || !is_string($input['store_code'] ?? null) || !isset($stores[$input['store_code']])
                    || !is_string($input['type_code'] ?? null) || !isset($typeIds[strtolower($input['type_code'])])) {
                    throw new LocalizedException(__('Invalid association, store or type.'));
                }
                $input['store_id'] = $stores[$input['store_code']];
                $input['type_id'] = $typeIds[strtolower($input['type_code'])];
                $identity = $input['rule_key'] . ':' . $input['store_id'];
                if (isset($existing[$identity])) { $result['existing']++; continue; }
                $row = $this->validator->validate($input, array_values($typeIds));
                $row['rule_key'] = $input['rule_key'];
                if (isset($sources[$row['rule_key']]) && $sources[$row['rule_key']] !== $row['source_product_id']) {
                    throw new LocalizedException(__('Store overrides must keep the same source product. Create a new association to change it.'));
                }
                $relation = implode(':', [$row['source_product_id'], $row['addon_product_id'], $row['type_id'], $row['store_id']]);
                if (isset($relations[$relation])) {
                    throw new LocalizedException(__('This source, add-on, type and store association already exists. Edit the existing row.'));
                }
                $sources[$row['rule_key']] = $row['source_product_id'];
                $relations[$relation] = true;
                if ($apply) { $this->repository->save($row); }
                $existing[$identity] = true;
                $result['imported']++;
            }
            if ($apply) { $db->commit(); $this->repository->invalidate(); }
        } catch (\Throwable $e) { if ($apply) { $db->rollBack(); } throw $e; }
        return $result;
    }
}
