<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Model;

final class Calculator
{
    public const METHODS = ['consumption', 'coverage', 'fixed'];
    public const MAX_VALUE = 1000000;

    public static function number($value, bool $allowZero = false): float
    {
        if (!is_scalar($value) || is_bool($value)) {
            throw new \InvalidArgumentException('Enter a valid decimal number.');
        }
        if (is_float($value) && (!is_finite($value) || abs($value - round($value, 6)) > 0.0000000001)) {
            throw new \InvalidArgumentException('Enter a valid decimal number.');
        }
        $text = is_float($value) && is_finite($value) ? rtrim(rtrim(sprintf('%.6F', $value), '0'), '.') : trim((string)$value);
        if (!preg_match('/^(?:0|[1-9][0-9]{0,6})(?:[.,][0-9]{1,6})?$/D', $text)) {
            throw new \InvalidArgumentException('Enter a valid decimal number.');
        }
        $number = (float)str_replace(',', '.', $text);
        if ($number > self::MAX_VALUE || ($allowZero ? $number < 0 : $number <= 0)) {
            throw new \InvalidArgumentException('The quantity is outside the allowed range.');
        }
        return $number;
    }

    public function required(string $method, float $quantity, float $amount, float $pack, float $factor): float
    {
        foreach ([$quantity, $amount, $pack, $factor] as $value) {
            if (!is_finite($value) || $value <= 0 || $value > self::MAX_VALUE) {
                throw new \InvalidArgumentException('The quantity is outside the allowed range.');
            }
        }
        switch ($method) {
            case 'consumption': $result = $quantity * $factor * $amount / $pack; break;
            case 'coverage': $result = $quantity * $factor / $amount; break;
            case 'fixed': $result = $amount; break;
            default: throw new \InvalidArgumentException('Select a supported calculation method.');
        }
        if (!is_finite($result) || $result > self::MAX_VALUE) {
            throw new \InvalidArgumentException('The calculated quantity is too large.');
        }
        return $result;
    }

    public function missing(float $required, float $present, float $step = 1.0, float $minimum = 1.0): float
    {
        if (!is_finite($required) || !is_finite($present) || $required < 0 || $present < 0
            || !is_finite($step) || $step <= 0 || !is_finite($minimum) || $minimum < 0) {
            throw new \InvalidArgumentException('Invalid quantity constraints.');
        }
        // Correct only floating point noise at an exact packaging boundary.
        $rounded = ceil(round($required / $step, 9)) * $step;
        $missing = max(0, $rounded - $present);
        if ($missing < 0.0000001) {
            return 0.0;
        }
        $target = ceil(round(max($present + $missing, $minimum) / $step, 9)) * $step;
        return round(max(0, $target - $present), 6);
    }

    public function resolve(array $rows, int $storeId): array
    {
        $selected = [];
        foreach ($rows as $row) {
            $scope = (int)$row['store_id'];
            if ($scope !== 0 && $scope !== $storeId) {
                continue;
            }
            $key = $row['rule_key'];
            if (!isset($selected[$key]) || $scope === $storeId) {
                $selected[$key] = $row;
            }
        }
        return array_values($selected);
    }
}
