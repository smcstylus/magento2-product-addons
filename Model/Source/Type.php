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

class Type implements \Magento\Framework\Data\OptionSourceInterface
{
    public function __construct(private \SMCstylus\ProductAddons\Model\Repository $repository) {}

    public function toOptionArray(): array
    {
        return array_map(static fn($type) => ['value' => (string)$type['type_id'], 'label' => $type['label']], $this->repository->types());
    }
}
