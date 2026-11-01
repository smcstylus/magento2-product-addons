<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Controller\Cart;

class Recommendations implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        private \Magento\Framework\View\Result\PageFactory $pages,
        private \Magento\Framework\Controller\Result\JsonFactory $json,
        private \SMCstylus\ProductAddons\Model\Config $config
    ) {}
    public function execute()
    {
        if (!$this->config->enabled()) {
            return $this->json->create()->setHeader('Cache-Control', 'private, no-store, max-age=0', true)->setData(['html' => '']);
        }
        $page = $this->pages->create()->addHandle('catalog_product_prices');
        $html = $page->getLayout()->createBlock(\SMCstylus\ProductAddons\Block\Cart::class)
            ->setTemplate('SMCstylus_ProductAddons::cart.phtml')->toHtml();
        return $this->json->create()->setHeader('Cache-Control', 'private, no-store, max-age=0', true)->setData(['html' => $html]);
    }
}
