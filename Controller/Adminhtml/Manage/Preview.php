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
class Preview extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::view';
    public function __construct(\Magento\Backend\App\Action\Context $context,
        private \Magento\Catalog\Api\ProductRepositoryInterface $products,
        private \SMCstylus\ProductAddons\Model\Recommendations $recommendations,
        private \Magento\Framework\Controller\Result\JsonFactory $json) { parent::__construct($context); }
    public function execute()
    {
        try {
            $sku = $this->getRequest()->getParam('sku');
            if (!is_string($sku) || strlen($sku) > 128) { throw new \InvalidArgumentException('Invalid SKU.'); }
            $store = (int)filter_var($this->getRequest()->getParam('store_id'), FILTER_VALIDATE_INT);
            if ($store <= 0) { throw new \InvalidArgumentException('Select a storefront store view.'); }
            $qty = \SMCstylus\ProductAddons\Model\Calculator::number($this->getRequest()->getParam('qty'));
            $product = $this->products->get(trim($sku), false, $store);
            $result = $this->recommendations->calculate([['product_id' => (int)$product->getId(), 'qty' => $qty]], $store);
            foreach ($result['items'] as &$item) { $item['sku'] = $item['product']->getSku(); $item['name'] = $item['product']->getName(); unset($item['product']); }
            return $this->json->create()->setData(['ok' => true] + $result);
        } catch (\Magento\Framework\Exception\LocalizedException | \InvalidArgumentException $e) {
            return $this->json->create()->setData(['ok' => false, 'message' => (string)__($e->getMessage())]);
        }
    }
}
