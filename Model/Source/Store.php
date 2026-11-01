<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Model\Source;

/** Store 0 is the default every store view inherits, so it is shown as "All Store Views", never "Admin". */
class Store implements \Magento\Framework\Data\OptionSourceInterface
{
    public function __construct(private \Magento\Store\Model\StoreManagerInterface $stores) {}

    public function toOptionArray(): array
    {
        $options = [['value' => '0', 'label' => __('All Store Views')]];
        foreach ($this->stores->getStores() as $store) {
            $options[] = ['value' => (string)$store->getId(), 'label' => $store->getName()];
        }
        return $options;
    }

    /** @return array<int, string> store id => label */
    public function labels(): array
    {
        $labels = [];
        foreach ($this->toOptionArray() as $option) { $labels[(int)$option['value']] = (string)$option['label']; }
        return $labels;
    }
}
