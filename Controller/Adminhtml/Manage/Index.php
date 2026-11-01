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
class Index extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::view';
    public function __construct(\Magento\Backend\App\Action\Context $context, private \Magento\Framework\View\Result\PageFactory $pages) { parent::__construct($context); }
    public function execute()
    {
        $page = $this->pages->create();
        $page->setActiveMenu('SMCstylus_ProductAddons::view');
        $page->getConfig()->getTitle()->prepend(__('Product Add-ons'));
        return $page;
    }
}
