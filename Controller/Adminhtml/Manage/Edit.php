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
class Edit extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::view';
    public function __construct(\Magento\Backend\App\Action\Context $context,
        private \Magento\Framework\View\Result\PageFactory $pages,
        private \SMCstylus\ProductAddons\Model\Repository $repository) { parent::__construct($context); }
    public function execute()
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id) {
            try { $this->repository->get($id); }
            catch (\Magento\Framework\Exception\LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
        }
        $page = $this->pages->create();
        $page->setActiveMenu('SMCstylus_ProductAddons::view');
        $page->getConfig()->getTitle()->prepend($id ? __('Edit association') : __('New association'));
        return $page;
    }
}
