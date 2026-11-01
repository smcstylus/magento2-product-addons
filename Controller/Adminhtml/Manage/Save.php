<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Controller\Adminhtml\Manage;
class Save extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::edit';
    public function __construct(\Magento\Backend\App\Action\Context $context,
        private \SMCstylus\ProductAddons\Model\Repository $repository,
        private \SMCstylus\ProductAddons\Model\RuleValidator $validator,
        private \Psr\Log\LoggerInterface $logger) { parent::__construct($context); }
    public function execute()
    {
        $input = $this->getRequest()->getPostValue();
        $db = $this->repository->db();
        $db->beginTransaction();
        $savedId = 0;
        try {
            if (!is_array($input) || strlen(json_encode($input)) > 32768) { throw new \Magento\Framework\Exception\LocalizedException(__('The form is too large.')); }
            $id = (int)($input['rule_id'] ?? 0);
            $old = $id ? $this->repository->get($id) : null;
            $bulk = $input['bulk_skus'] ?? '';
            if (!is_string($bulk)) { throw new \Magento\Framework\Exception\LocalizedException(__('Invalid field value.')); }
            $skus = $id || trim($bulk) === '' ? [$input['source_sku'] ?? ''] : array_values(array_unique(preg_split('/[\r\n]+/', trim($bulk))));
            if (count($skus) > 100) { throw new \Magento\Framework\Exception\LocalizedException(__('Apply to at most 100 products at once.')); }
            foreach ($skus as $sku) {
                $input['source_sku'] = $sku;
                $row = $this->validator->validate($input);
                $row['rule_key'] = $old['rule_key'] ?? bin2hex(random_bytes(16));
                $existing = $db->fetchOne($db->select()->from($this->repository->table('rule'), 'rule_id')
                    ->where('rule_key = ?', $row['rule_key'])->where('store_id = ?', $row['store_id']));
                $row['rule_id'] = (int)$existing;
                $savedId = $this->repository->save($row);
            }
            $db->commit();
            $this->repository->invalidate();
            $this->messageManager->addSuccessMessage(__('Associations saved.'));
            return count($skus) > 1 ? $this->resultRedirectFactory->create()->setPath('*/*/')
                : $this->resultRedirectFactory->create()->setPath('*/*/edit', ['id' => $savedId]);
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $db->rollBack(); $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $db->rollBack(); $this->logger->error('Product Add-ons save failed.', ['error_type' => get_class($e)]);
            $this->messageManager->addErrorMessage(__('The associations could not be saved.'));
        }
        // Keep what was typed so a validation error does not empty the form.
        $this->_getSession()->setSmcProductAddonsForm(is_array($input) ? $input : []);
        $id = (int)($input['rule_id'] ?? 0);
        return $this->resultRedirectFactory->create()->setPath('*/*/edit', $id ? ['id' => $id] : []);
    }
}
