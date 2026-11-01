<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Block;

class Product extends \Magento\Framework\View\Element\Template implements \Magento\Framework\DataObject\IdentityInterface
{
    /** Default template, so a content directive needs only the class: {{block class="SMCstylus\ProductAddons\Block\Product"}} */
    protected $_template = 'SMCstylus_ProductAddons::product.phtml';

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        private \Magento\Framework\Registry $registry,
        private \SMCstylus\ProductAddons\Model\Recommendations $recommendations,
        private \SMCstylus\ProductAddons\Model\Config $config,
        private \SMCstylus\ProductAddons\Model\Repository $repository,
        array $data = []
    ) { parent::__construct($context, $data); }

    public function items(): array
    {
        $product = $this->registry->registry('current_product');
        if (!$product || !$this->config->enabled()) { return []; }
        return $this->recommendations->calculate(
            [['product_id' => (int)$product->getId(), 'qty' => 1]],
            (int)$this->_storeManager->getStore()->getId()
        )['items'];
    }

    public function getIdentities(): array
    {
        $product = $this->registry->registry('current_product');
        if (!$product || !$this->config->enabled()) { return []; }
        $ids = [(int)$product->getId()];
        foreach ($this->repository->rows($ids, (int)$this->_storeManager->getStore()->getId()) as $row) {
            $ids[] = (int)$row['addon_product_id'];
        }
        return array_map(static fn($id) => \Magento\Catalog\Model\Product::CACHE_TAG . '_' . $id, array_unique($ids));
    }
}
