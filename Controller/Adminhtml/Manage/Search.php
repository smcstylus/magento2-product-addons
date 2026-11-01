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
class Search extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::view';
    public function __construct(\Magento\Backend\App\Action\Context $context,
        private \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $products,
        private \Magento\Framework\Controller\Result\JsonFactory $json,
        private \Magento\Framework\App\ResourceConnection $resource) { parent::__construct($context); }
    public function execute()
    {
        $query = $this->getRequest()->getParam('q', '');
        $items = [];
        if (is_string($query) && mb_strlen(trim($query)) >= 2 && mb_strlen($query) <= 80) {
            $pattern = '%' . addcslashes(trim($query), '%_\\') . '%';
            // The name is matched in every store view, so "adeziv" finds the product whose default name is English.
            $db = $this->resource->getConnection();
            $names = $db->select()->from(['v' => $this->resource->getTableName('catalog_product_entity_varchar')], ['entity_id', 'value'])
                ->join(['a' => $this->resource->getTableName('eav_attribute')], 'a.attribute_id = v.attribute_id', [])
                ->join(['t' => $this->resource->getTableName('eav_entity_type')], "t.entity_type_id = a.entity_type_id AND t.entity_type_code = 'catalog_product'", [])
                ->where('a.attribute_code = ?', 'name')->where('v.value LIKE ?', $pattern)->limit(200);
            $matched = $db->fetchPairs($names);
            $ids = array_merge(array_keys($matched), $db->fetchCol($db->select()->from($this->resource->getTableName('catalog_product_entity'), 'entity_id')
                ->where('sku LIKE ?', $pattern)->limit(200)));
            $collection = $this->products->create()->setStoreId(0)->addAttributeToSelect(['name'])
                ->addFieldToFilter('entity_id', ['in' => $ids ?: [0]])->setPageSize(20);
            if ($this->getRequest()->getParam('addons')) {
                // Only products that can be an add-on: simple or virtual, without required options.
                $collection->addAttributeToFilter('type_id', ['in' => ['simple', 'virtual']])->addAttributeToFilter('required_options', 0);
            }
            foreach ($collection as $product) {
                $label = $product->getSku() . ' — ' . $product->getName();
                $other = $matched[$product->getId()] ?? '';
                if ($other !== '' && $other !== $product->getName()) { $label .= ' (' . $other . ')'; }
                $items[] = ['id' => (int)$product->getId(), 'sku' => $product->getSku(), 'label' => $label];
            }
        }
        return $this->json->create()->setData($items);
    }
}
