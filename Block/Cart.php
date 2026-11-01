<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Block;

class Cart extends \Magento\Catalog\Block\Product\AbstractProduct
{
    public function __construct(
        \Magento\Catalog\Block\Product\Context $context,
        private \Magento\Checkout\Model\Session $session,
        private \SMCstylus\ProductAddons\Model\Recommendations $recommendations,
        public \SMCstylus\ProductAddons\Model\Config $config,
        private \Magento\Framework\Data\Form\FormKey $formKeySource,
        array $data = []
    ) { parent::__construct($context, $data); }

    /** Frontend blocks have no getFormKey(); the AJAX refresh has no formkey block either. */
    public function formKey(): string { return $this->formKeySource->getFormKey(); }

    public function recommendations(): array
    {
        if (!$this->config->enabled()) { return ['items' => [], 'issues' => []]; }
        return $this->recommendations->forQuote($this->session->getQuote());
    }

    public function formula(array $detail): string
    {
        $n = static fn($v) => rtrim(rtrim(number_format((float)$v, 4, '.', ''), '0'), '.');
        if ($detail['method'] === 'fixed') { return (string)__('Fixed quantity: %1', $n($detail['amount'])); }
        $base = $n($detail['source_qty']) . ' × ' . $n($detail['factor']) . ' ' . $detail['basis_unit'];
        return $detail['method'] === 'coverage'
            ? $base . ' ÷ ' . $n($detail['amount'])
            : $base . ' × ' . $n($detail['amount']) . ' ' . $detail['content_unit'] . ' ÷ ' . $n($detail['pack_size']);
    }
}
