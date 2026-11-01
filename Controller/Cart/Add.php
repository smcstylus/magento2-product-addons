<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Controller\Cart;

use Magento\Framework\Exception\LocalizedException;
use SMCstylus\ProductAddons\Model\Calculator;

class Add extends \Magento\Framework\App\Action\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        private \Magento\Framework\Data\Form\FormKey\Validator $formKey,
        private \Magento\Checkout\Model\Cart $cart,
        private \Magento\Catalog\Api\ProductRepositoryInterface $products,
        private \SMCstylus\ProductAddons\Model\Recommendations $recommendations,
        private \SMCstylus\ProductAddons\Model\Config $config,
        private \Magento\Framework\App\ResourceConnection $resource,
        private \Psr\Log\LoggerInterface $logger
    ) { parent::__construct($context); }

    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('checkout/cart');
        if (!$this->formKey->validate($this->getRequest()) || !$this->config->enabled()) {
            $this->messageManager->addErrorMessage(__('Your session has expired. Please reload the cart.'));
            return $redirect;
        }
        $db = $this->resource->getConnection();
        $transaction = false;
        try {
            $quote = $this->cart->getQuote();
            $items = $this->recommendations->forQuote($quote)['items'];
            $selected = $this->getRequest()->getPost('selected', []);
            $single = $this->getRequest()->getPost('single');
            if ($single !== null) { $selected = [$single]; }
            $quantities = $this->getRequest()->getPost('qty', []);
            if (!is_array($selected) || !$selected || count($selected) > 50 || !is_array($quantities)) {
                throw new LocalizedException(__('Select up to 50 recommended add-ons.'));
            }
            $requests = [];
            foreach ($selected as $id) {
                $id = filter_var($id, FILTER_VALIDATE_INT);
                if (!$id || !isset($items[$id]) || !$items[$id]['available'] || $items[$id]['qty'] <= 0) {
                    throw new LocalizedException(__('The recommendations have changed. Please review the cart.'));
                }
                $requests[$id] = Calculator::number($quantities[$id] ?? $items[$id]['qty']);
            }
            // One failed item rolls the entire selection back, including nested quote saves.
            $db->beginTransaction(); $transaction = true;
            foreach ($requests as $id => $qty) {
                $product = $this->products->getById($id, false, (int)$quote->getStoreId(), true);
                $this->cart->addProduct($product, ['qty' => $qty]);
            }
            $this->cart->save();
            $db->commit(); $transaction = false;
            $this->messageManager->addSuccessMessage(__('The selected add-ons were added to your cart.'));
        } catch (LocalizedException | \InvalidArgumentException $e) {
            if ($transaction) { $db->rollBack(); }
            $this->messageManager->addErrorMessage(__($e->getMessage()));
        } catch (\Throwable $e) {
            if ($transaction) { $db->rollBack(); }
            $this->logger->error('Product Add-ons cart operation failed.', ['error_type' => get_class($e)]);
            $this->messageManager->addErrorMessage(__('The add-ons could not be added. Please try again.'));
        }
        return $redirect;
    }
}
