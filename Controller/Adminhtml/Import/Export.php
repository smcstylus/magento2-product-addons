<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Controller\Adminhtml\Import;
class Export extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::import';
    public function __construct(\Magento\Backend\App\Action\Context $context, private \SMCstylus\ProductAddons\Model\Transfer $transfer) { parent::__construct($context); }
    public function execute()
    {
        return $this->getResponse()->setHeader('Content-Type', 'application/json', true)
            ->setHeader('Cache-Control', 'no-store', true)->setHeader('X-Content-Type-Options', 'nosniff', true)
            ->setHeader('Content-Disposition', 'attachment; filename="product-addons.json"', true)->setBody($this->transfer->export());
    }
}
