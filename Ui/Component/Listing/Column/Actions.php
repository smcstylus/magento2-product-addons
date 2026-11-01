<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Ui\Component\Listing\Column;

class Actions extends \Magento\Ui\Component\Listing\Columns\Column
{
    public function __construct(
        \Magento\Framework\View\Element\UiComponent\ContextInterface $context,
        \Magento\Framework\View\Element\UiComponentFactory $uiComponentFactory,
        private \Magento\Framework\UrlInterface $urlBuilder,
        private \Magento\Framework\AuthorizationInterface $authorization,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) { return $dataSource; }
        $canEdit = $this->authorization->isAllowed('SMCstylus_ProductAddons::edit');
        foreach ($dataSource['data']['items'] as &$item) {
            $id = (int)$item['rule_id'];
            $actions = ['edit' => ['href' => $this->urlBuilder->getUrl('smcproductaddons/manage/edit', ['id' => $id]),
                'label' => $canEdit ? __('Edit') : __('View')]];
            if ($canEdit) {
                $actions['delete'] = [
                    'href' => $this->urlBuilder->getUrl('smcproductaddons/manage/delete', ['rule_id' => $id]),
                    'label' => __('Delete'), 'post' => true,
                    'confirm' => ['title' => __('Delete association'),
                        'message' => __('Delete this association? A store override falls back to All Store Views.')],
                ];
            }
            $item[$this->getData('name')] = $actions;
        }
        return $dataSource;
    }
}
