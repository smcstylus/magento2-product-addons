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

/** Shared block of the edit, types, test and import pages. */
class Workspace extends \Magento\Backend\Block\Template
{
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        public \SMCstylus\ProductAddons\Model\Repository $repository,
        public \SMCstylus\ProductAddons\Model\RuleValidator $ruleValidator,
        public \SMCstylus\ProductAddons\Model\Source\Store $storeSource,
        public \SMCstylus\ProductAddons\Model\Source\Method $methodSource,
        private \Magento\Catalog\Api\ProductRepositoryInterface $products,
        private \Magento\Framework\AuthorizationInterface $authorization,
        array $data = []
    ) { parent::__construct($context, $data); }

    public function allowed(string $action): bool { return $this->authorization->isAllowed('SMCstylus_ProductAddons::' . $action); }

    /** @return array<int, string> store id => label, "All Store Views" first */
    public function stores(): array { return $this->storeSource->labels(); }

    public function form(): array
    {
        $id = (int)$this->getRequest()->getParam('id');
        $defaults = ['rule_id' => 0, 'store_id' => 0, 'enabled' => 1, 'sort_order' => 0, 'method' => 'consumption', 'type_id' => 0,
            'amount' => 1, 'pack_size' => 1, 'factor' => 1, 'basis_unit' => 'unit', 'content_unit' => 'unit', 'pack_label' => 'pack',
            'label' => '', 'amount_attribute' => '', 'fallback_attribute' => '', 'pack_attribute' => '', 'factor_attribute' => '',
            'source_sku' => (string)$this->getRequest()->getParam('sku', '')];
        if ($id) {
            $row = $this->repository->get($id);
            $row['source_sku'] = $this->products->getById((int)$row['source_product_id'])->getSku();
            $row['addon_sku'] = $this->products->getById((int)$row['addon_product_id'])->getSku();
            foreach (['amount', 'pack_size', 'factor'] as $key) {
                $row[$key] = rtrim(rtrim((string)$row[$key], '0'), '.');
            }
            $defaults = $row + $defaults;
        }
        // Values typed before a failed save win over the stored ones.
        $typed = $this->_backendSession->getSmcProductAddonsForm(true);
        if (is_array($typed) && (int)($typed['rule_id'] ?? 0) === $id) {
            $typed['enabled'] = !empty($typed['enabled']);
            return array_intersect_key($typed, $defaults + ['addon_sku' => '', 'bulk_skus' => '']) + $defaults;
        }
        return $defaults;
    }

    /** Store overrides of the association being edited, for the "Store views" list on the form. */
    public function scopes(array $form): array
    {
        if (empty($form['rule_key'])) { return []; }
        $db = $this->repository->db();
        return $db->fetchAll($db->select()->from($this->repository->table('rule'), ['rule_id', 'store_id', 'enabled'])
            ->where('rule_key = ?', $form['rule_key'])->order('store_id'));
    }
}
