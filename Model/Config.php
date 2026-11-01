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

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public function __construct(private ScopeConfigInterface $config) {}
    public function enabled(?int $storeId = null): bool
    {
        return $this->config->isSetFlag('smc_product_addons/general/enabled', ScopeInterface::SCOPE_STORE, $storeId);
    }
    public function title(?int $storeId = null): string
    {
        return (string)($this->config->getValue('smc_product_addons/general/title', ScopeInterface::SCOPE_STORE, $storeId)
            ?: __('Complete your order'));
    }
}
