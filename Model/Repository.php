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

class Repository implements \Magento\Framework\DataObject\IdentityInterface
{
    private array $changedProducts = [];
    public function __construct(private ResourceConnection $resource,
        private \Magento\Framework\Event\ManagerInterface $events,
        private \Psr\Log\LoggerInterface $logger,
        private \SMCstylus\ProductAddons\Model\ResourceModel\Rule\CollectionFactory $collections) {}
    public function db() { return $this->resource->getConnection(); }
    public function table(string $name): string { return $this->resource->getTableName('smcstylus_product_addon_' . $name); }

    public function types(): array
    {
        return $this->db()->fetchAll($this->db()->select()->from($this->table('type'))->order(['sort_order', 'label']));
    }

    public function rows(array $productIds, int $storeId): array
    {
        if (!$productIds) { return []; }
        return $this->db()->fetchAll($this->db()->select()
            ->from(['r' => $this->table('rule')])
            ->join(['t' => $this->table('type')], 't.type_id = r.type_id', ['type_label' => 'label', 'type_enabled' => 'enabled'])
            ->where('r.source_product_id IN (?)', array_unique(array_map('intval', $productIds)))
            ->where('r.store_id IN (?)', [0, $storeId])->order(['t.sort_order', 'r.sort_order', 'r.rule_id']));
    }

    public function get(int $id): array
    {
        $row = $this->db()->fetchRow($this->db()->select()->from($this->table('rule'))->where('rule_id = ?', $id));
        if (!$row) { throw new LocalizedException(__('The association no longer exists.')); }
        return $row;
    }

    public function save(array $data): int
    {
        $id = (int)($data['rule_id'] ?? 0);
        unset($data['rule_id']);
        $conflict = $this->db()->fetchOne($this->db()->select()->from($this->table('rule'), 'rule_id')
            ->where('rule_key = ?', $data['rule_key'])->where('source_product_id <> ?', $data['source_product_id']));
        if ($conflict) { throw new LocalizedException(__('Store overrides must keep the same source product. Create a new association to change it.')); }
        $duplicate = $this->db()->fetchOne($this->db()->select()->from($this->table('rule'), 'rule_id')
            ->where('source_product_id = ?', $data['source_product_id'])->where('addon_product_id = ?', $data['addon_product_id'])
            ->where('type_id = ?', $data['type_id'])->where('store_id = ?', $data['store_id'])->where('rule_id <> ?', $id));
        if ($duplicate) { throw new LocalizedException(__('This source, add-on, type and store association already exists. Edit the existing row.')); }
        $this->changedProducts[] = (int)$data['source_product_id'];
        if ($id) {
            $this->get($id);
            $this->db()->update($this->table('rule'), $data, ['rule_id = ?' => $id]);
            return $id;
        }
        $this->db()->insert($this->table('rule'), $data);
        return (int)$this->db()->lastInsertId($this->table('rule'));
    }

    /** Associations of one source product in every store view, for the product form section. */
    public function forProduct(int $productId): array
    {
        $collection = $this->collections->create()->applyFilters(['source_product_id' => $productId]);
        $collection->getSelect()->reset(\Magento\Framework\DB\Select::ORDER)->order(['t.sort_order', 'main_table.store_id', 'main_table.rule_id']);
        return $collection->getData();
    }

    /**
     * Adds an association from the product form. The calculation settings are copied from the latest association
     * of the same type, so a new adhesive is calculated like the existing ones; without one it recommends one pack.
     */
    public function addForProduct(int $sourceId, int $addonId, int $typeId, int $storeId): int
    {
        $db = $this->db();
        $template = $db->fetchRow($db->select()->from($this->table('rule'))->where('type_id = ?', $typeId)
            ->order(['store_id ASC', 'rule_id DESC'])->limit(1)) ?: ['method' => 'fixed', 'amount' => 1, 'pack_size' => 1, 'factor' => 1,
            'amount_attribute' => '', 'fallback_attribute' => '', 'pack_attribute' => '', 'factor_attribute' => '',
            'basis_unit' => 'unit', 'content_unit' => 'unit', 'pack_label' => 'pack'];
        // The same add-on and type on All Store Views makes this row a store override of it.
        $key = $storeId ? $db->fetchOne($db->select()->from($this->table('rule'), 'rule_key')->where('source_product_id = ?', $sourceId)
            ->where('addon_product_id = ?', $addonId)->where('type_id = ?', $typeId)->where('store_id = 0')) : false;
        $row = array_intersect_key($template, array_flip(['method', 'amount', 'pack_size', 'factor', 'amount_attribute', 'fallback_attribute',
            'pack_attribute', 'factor_attribute', 'basis_unit', 'content_unit', 'pack_label']));
        return $this->save($row + ['rule_key' => $key ?: bin2hex(random_bytes(16)), 'source_product_id' => $sourceId,
            'addon_product_id' => $addonId, 'type_id' => $typeId, 'store_id' => $storeId, 'enabled' => 1, 'sort_order' => 0, 'label' => '']);
    }

    public function setEnabled(int $id, bool $enabled): void
    {
        $this->changedProducts[] = (int)$this->get($id)['source_product_id'];
        $this->db()->update($this->table('rule'), ['enabled' => (int)$enabled], ['rule_id = ?' => $id]);
    }

    public function remove(int $id): void
    {
        $this->changedProducts[] = (int)$this->get($id)['source_product_id'];
        $this->db()->delete($this->table('rule'), ['rule_id = ?' => $id]);
    }

    public function type(array $input): int
    {
        $id = filter_var($input['type_id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id === false || $id < 0) { throw new LocalizedException(__('Invalid field value.')); }
        $data = $this->typeData($input);
        if ($id) {
            if (!$this->db()->fetchOne($this->db()->select()->from($this->table('type'), 'type_id')->where('type_id = ?', $id))) {
                throw new LocalizedException(__('The type no longer exists.'));
            }
            $this->db()->update($this->table('type'), $data, ['type_id = ?' => $id]);
            $this->changedProducts = array_merge($this->changedProducts, $this->db()->fetchCol(
                $this->db()->select()->from($this->table('rule'), 'source_product_id')->where('type_id = ?', $id)));
            return $id;
        }
        $data['code'] = 'type-' . bin2hex(random_bytes(8));
        $this->db()->insert($this->table('type'), $data);
        return (int)$this->db()->lastInsertId();
    }

    public function typeData(array $input): array
    {
        if (!is_string($input['label'] ?? null) || !is_scalar($input['sort_order'] ?? 0)) {
            throw new LocalizedException(__('Invalid field value.'));
        }
        $label = trim($input['label']);
        if ($label === '' || mb_strlen($label) > 80 || preg_match('/[<>\x00-\x1F]/u', $label)) {
            throw new LocalizedException(__('Enter a plain-text label of up to 80 characters.'));
        }
        return ['label' => $label, 'enabled' => !empty($input['enabled']) ? 1 : 0,
            'sort_order' => max(0, min(9999, (int)($input['sort_order'] ?? 0)))];
    }

    public function getIdentities(): array
    {
        return array_map(static fn($id) => \Magento\Catalog\Model\Product::CACHE_TAG . '_' . (int)$id,
            array_unique($this->changedProducts));
    }

    public function invalidate(array $sourceIds = []): void
    {
        $this->changedProducts = array_merge($this->changedProducts, $sourceIds);
        if (!$this->changedProducts) { return; }
        try { $this->events->dispatch('clean_cache_by_tags', ['object' => $this]); }
        catch (\Throwable $e) {
            // The data is already committed; a cache failure must not trigger a false rollback.
            $this->logger->warning('Product Add-ons cache invalidation failed.', ['error_type' => get_class($e)]);
        }
        $this->changedProducts = [];
    }
}
