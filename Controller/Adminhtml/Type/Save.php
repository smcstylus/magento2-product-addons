<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Controller\Adminhtml\Type;
class Save extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::types';
    public function __construct(\Magento\Backend\App\Action\Context $context, private \SMCstylus\ProductAddons\Model\Repository $repository) { parent::__construct($context); }
    public function execute()
    {
        try { $this->repository->type((array)$this->getRequest()->getPostValue()); $this->repository->invalidate(); $this->messageManager->addSuccessMessage(__('Type saved.')); }
        catch (\Magento\Framework\Exception\LocalizedException $e) { $this->messageManager->addErrorMessage($e->getMessage()); }
        catch (\Throwable $e) { $this->messageManager->addErrorMessage(__('The type could not be saved.')); }
        return $this->resultRedirectFactory->create()->setPath('smcproductaddons/type/index');
    }
}
