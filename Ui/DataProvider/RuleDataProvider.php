<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Ui\DataProvider;

use SMCstylus\ProductAddons\Model\ResourceModel\Rule\CollectionFactory;

class RuleDataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private \SMCstylus\ProductAddons\Model\Source\Method $methods,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
    }

    public function addFilter(\Magento\Framework\Api\Filter $filter)
    {
        // Text filters arrive as "like" with %...% already around the value.
        $this->collection->applyFilters([$filter->getField() => $filter->getValue()]);
    }

    public function getData()
    {
        $data = $this->collection->toArray();
        foreach ($data['items'] as &$row) {
            $row['calculation'] = $this->methods->summary($row);
        }
        return $data;
    }
}
