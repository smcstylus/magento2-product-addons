<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Model\ResourceModel;

/** Resource for the associations grid; writes go through Model\Repository. */
class Rule extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    protected function _construct()
    {
        $this->_init('smcstylus_product_addon_rule', 'rule_id');
    }
}
