<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Observer;

use Magento\Framework\Exception\LocalizedException;

/**
 * catalog_product_save_after (admin): applies the "Product Add-ons" section of the product form, only when it was
 * changed. Payload: {"rows":[{"id":1,"enabled":true}],"added":[{"addon_id":5,"type_id":2,"store_id":0}]}; a stored
 * row missing from "rows" was removed. A failure never fails the product save: it is rolled back and reported.
 */
class SaveProductAddons implements \Magento\Framework\Event\ObserverInterface
{
    private const MAX_ROWS = 200;

    public function __construct(
        private \SMCstylus\ProductAddons\Model\Repository $repository,
        private \Magento\Catalog\Api\ProductRepositoryInterface $products,
        private \Magento\Store\Model\StoreManagerInterface $stores,
        private \Magento\Framework\AuthorizationInterface $authorization,
        private \Magento\Framework\Message\ManagerInterface $messages,
        private \Psr\Log\LoggerInterface $logger
    ) {}

    public function execute(\Magento\Framework\Event\Observer $observer): void
    {
        $product = $observer->getEvent()->getProduct();
        $raw = $product->getData('smc_product_addons');
        if (!is_string($raw) || trim($raw) === '' || !$this->authorization->isAllowed('SMCstylus_ProductAddons::edit')) { return; }
        $sourceId = (int)$product->getId();
        $db = $this->repository->db();
        $db->beginTransaction();
        try {
            $payload = json_decode($raw, true, 4, JSON_THROW_ON_ERROR);
            $rows = $payload['rows'] ?? null; $added = $payload['added'] ?? null;
            if (!is_array($rows) || !is_array($added) || count($rows) + count($added) > self::MAX_ROWS) {
                throw new LocalizedException(__('Invalid field value.'));
            }
            $kept = [];
            foreach ($rows as $row) {
                if (!is_array($row) || !is_int($row['id'] ?? null)) { throw new LocalizedException(__('Invalid field value.')); }
                $kept[$row['id']] = !empty($row['enabled']);
            }
            // Only this product's rows can be changed or removed, whatever ids were posted.
            foreach ($this->repository->forProduct($sourceId) as $stored) {
                $id = (int)$stored['rule_id'];
                if (!isset($kept[$id])) { $this->repository->remove($id); }
                elseif ((bool)$stored['enabled'] !== $kept[$id]) { $this->repository->setEnabled($id, $kept[$id]); }
            }
            $typeIds = array_map('intval', array_column($this->repository->types(), 'type_id'));
            foreach ($added as $row) {
                $addonId = (int)($row['addon_id'] ?? 0); $typeId = (int)($row['type_id'] ?? 0); $storeId = (int)($row['store_id'] ?? -1);
                if (!in_array($typeId, $typeIds, true)) { throw new LocalizedException(__('Select an existing add-on type.')); }
                $this->stores->getStore($storeId);
                $addon = $this->products->getById($addonId);
                if ($addonId === $sourceId) { throw new LocalizedException(__('A product cannot recommend itself.')); }
                if (!in_array($addon->getTypeId(), ['simple', 'virtual'], true) || $addon->getRequiredOptions()) {
                    throw new LocalizedException(__('Choose a simple or virtual add-on without required options.'));
                }
                $this->repository->addForProduct($sourceId, $addonId, $typeId, $storeId);
            }
            $db->commit();
            $this->repository->invalidate();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->logger->warning('Product Add-ons section not saved.', ['product_id' => $sourceId, 'error_type' => get_class($e)]);
            $this->messages->addWarningMessage(__('The product was saved, but its add-ons were not: %1',
                $e instanceof LocalizedException ? $e->getMessage() : __('The operation failed.')));
        }
    }
}
