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
class MassStatus extends AbstractMass
{
    public function execute()
    {
        $enabled = $this->getRequest()->getParam('enabled') === '1';
        return $this->apply(fn(int $id) => $this->repository->setEnabled($id, $enabled),
            $enabled ? __('%1 association(s) enabled.') : __('%1 association(s) disabled.'));
    }
}
