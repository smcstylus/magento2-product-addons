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

/** Selected rows, or "select all" resolved through the grid's own filters minus the excluded rows. */
abstract class AbstractMass extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::edit';
    public function __construct(\Magento\Backend\App\Action\Context $context,
        protected \SMCstylus\ProductAddons\Model\Repository $repository,
        private \SMCstylus\ProductAddons\Model\ResourceModel\Rule\CollectionFactory $collections) { parent::__construct($context); }

    /** @return int[] */
    protected function ids(): array
    {
        $request = $this->getRequest();
        $selected = $request->getParam('selected');
        if (is_array($selected)) { return array_values(array_unique(array_map('intval', $selected))); }
        $excluded = $request->getParam('excluded');
        if ($excluded !== 'false' && !is_array($excluded)) { return []; }
        $filters = $request->getParam('filters', []);
        $collection = $this->collections->create()->applyFilters(is_array($filters) ? $filters : []);
        $search = $request->getParam('search', '');
        if (is_string($search) && trim($search) !== '') { $collection->searchText($search); }
        return array_values(array_diff(array_map('intval', $collection->getAllIds()), array_map('intval', is_array($excluded) ? $excluded : [])));
    }

    /** Applies $change to every id in one transaction, then cleans the affected product pages. */
    protected function apply(callable $change, \Magento\Framework\Phrase $done)
    {
        $ids = $this->ids();
        $db = $this->repository->db();
        $db->beginTransaction();
        try {
            foreach ($ids as $id) { $change($id); }
            $db->commit();
            $this->repository->invalidate();
            $ids ? $this->messageManager->addSuccessMessage(__($done->getText(), count($ids))) : $this->messageManager->addNoticeMessage(__('Nothing selected.'));
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->messageManager->addErrorMessage($e instanceof \Magento\Framework\Exception\LocalizedException ? $e->getMessage() : __('The operation failed. Nothing was changed.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
