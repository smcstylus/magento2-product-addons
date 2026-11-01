<?php
/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
declare(strict_types=1);

namespace SMCstylus\ProductAddons\Controller\Adminhtml\Import;
class Run extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_ProductAddons::import';
    public function __construct(\Magento\Backend\App\Action\Context $context,
        private \SMCstylus\ProductAddons\Model\LegacyImport $legacy,
        private \SMCstylus\ProductAddons\Model\Transfer $transfer,
        private \Magento\Framework\Controller\Result\JsonFactory $json,
        private \Psr\Log\LoggerInterface $logger) { parent::__construct($context); }
    public function execute()
    {
        try {
            $apply = $this->getRequest()->getParam('apply') === '1';
            if ($this->getRequest()->getParam('source') === 'legacy') {
                if (!$this->legacy->available()) { throw new \Magento\Framework\Exception\LocalizedException(__('Laconica Suppliers fields were not found in this store.')); }
                $report = $this->legacy->run($apply);
            } else {
                $file = $this->getRequest()->getFiles('import_file');
                if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                    || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
                    || (int)$file['size'] > \SMCstylus\ProductAddons\Model\Transfer::MAX_BYTES) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('Upload a JSON export smaller than 2 MB.'));
                }
                $report = $this->transfer->import((string)file_get_contents($file['tmp_name'], false, null, 0, \SMCstylus\ProductAddons\Model\Transfer::MAX_BYTES + 1), $apply);
            }
            return $this->json->create()->setData(['ok' => true, 'applied' => $apply, 'report' => $report]);
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            return $this->json->create()->setData(['ok' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $this->logger->error('Product Add-ons import failed.', ['error_type' => get_class($e)]);
            return $this->json->create()->setData(['ok' => false, 'message' => (string)__('The import failed. No changes were applied.')]);
        }
    }
}
