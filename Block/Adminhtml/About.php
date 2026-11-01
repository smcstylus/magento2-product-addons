<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Block\Adminhtml;
class About extends \SMCstylus\MainCore\Block\Adminhtml\AbstractAbout
{
    public function getModuleSystemName(): string { return 'SMCstylus_ProductAddons'; }
    public function getIconClass(): string { return 'ri-shopping-basket-2-line'; }
    public function getHelpUrl(): ?string { return $this->getUrl('smcproductaddons/help/index'); }
    public function getConfigUrl(): ?string { return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_product_addons']); }
}
