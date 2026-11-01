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

class Method implements \Magento\Framework\Data\OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'consumption', 'label' => __('Consumption per unit')],
            ['value' => 'coverage', 'label' => __('Coverage per pack')],
            ['value' => 'fixed', 'label' => __('Fixed quantity')],
        ];
    }

    /** One-line description of a stored association, e.g. "[usage_per_m2] kg/m² ÷ [weight] kg". */
    public function summary(array $row): string
    {
        $value = static fn($number, $attribute) => $attribute !== ''
            ? '[' . $attribute . ']' : rtrim(rtrim(number_format((float)$number, 6, '.', ''), '0'), '.');
        $amount = $value($row['amount'], (string)$row['amount_attribute']);
        $factor = (string)$row['factor_attribute'] !== '' || (float)$row['factor'] !== 1.0
            ? ' × ' . $value($row['factor'], (string)$row['factor_attribute']) : '';
        return match ($row['method']) {
            'consumption' => $amount . ' ' . $row['content_unit'] . '/' . $row['basis_unit'] . $factor
                . ' ÷ ' . $value($row['pack_size'], (string)$row['pack_attribute']) . ' ' . $row['content_unit'],
            'coverage' => '1 ' . $row['pack_label'] . ' / ' . $amount . ' ' . $row['basis_unit'] . $factor,
            default => $amount . ' ' . $row['pack_label'],
        };
    }
}
