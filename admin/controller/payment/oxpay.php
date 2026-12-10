<?php
namespace Opencart\Admin\Controller\Extension\Oxpay\Payment;

/**
 * Admin controller for OxPay Crypto Payment Gateway (OpenCart 4.x).
 */
class Oxpay extends \Opencart\System\Engine\Controller {
    /**
     * Render OxPay gateway configuration form.
     *
     * @return void
     */
    public function index(): void {
        $this->load->language('extension/oxpay/payment/oxpay');
        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token']),
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment'),
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/oxpay/payment/oxpay', 'user_token=' . $this->session->data['user_token']),
        ];

        $data['save'] = $this->url->link('extension/oxpay/payment/oxpay.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');

        $data['payment_oxpay_title']             = $this->config->get('payment_oxpay_title') ?: 'Pay with Crypto (USDT, TON, BTC, SOL)';
        $data['payment_oxpay_api_url']           = $this->config->get('payment_oxpay_api_url') ?: 'https://oxwallet.app';
        $data['payment_oxpay_api_key']           = (string) $this->config->get('payment_oxpay_api_key');
        $data['payment_oxpay_webhook_secret']    = (string) $this->config->get('payment_oxpay_webhook_secret');
        $data['payment_oxpay_custody_mode']      = (string) $this->config->get('payment_oxpay_custody_mode');
        $data['payment_oxpay_replay_protection'] = $this->config->get('payment_oxpay_replay_protection') !== null
            ? (int) $this->config->get('payment_oxpay_replay_protection')
            : 1;
        $data['payment_oxpay_pending_status_id']  = (int) ($this->config->get('payment_oxpay_pending_status_id') ?: 1);
        $data['payment_oxpay_paid_status_id']     = (int) ($this->config->get('payment_oxpay_paid_status_id') ?: 2);
        $data['payment_oxpay_partial_status_id']  = (int) ($this->config->get('payment_oxpay_partial_status_id') ?: 1);
        $data['payment_oxpay_canceled_status_id'] = (int) ($this->config->get('payment_oxpay_canceled_status_id') ?: 7);
        $data['payment_oxpay_geo_zone_id']        = (int) $this->config->get('payment_oxpay_geo_zone_id');
        $data['payment_oxpay_status']             = (int) $this->config->get('payment_oxpay_status');
        $data['payment_oxpay_sort_order']         = (int) $this->config->get('payment_oxpay_sort_order');

        $catalogBase          = defined('HTTP_CATALOG') ? rtrim(HTTP_CATALOG, '/') . '/' : '';
        $data['webhook_url']  = $catalogBase . 'index.php?route=extension/oxpay/payment/oxpay.webhook';

        $this->load->model('localisation/order_status');
        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        $this->load->model('localisation/geo_zone');
        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        $data['header']      = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer']      = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/oxpay/payment/oxpay', $data));
    }

    /**
     * Save OxPay gateway configuration via AJAX POST.
     *
     * @return void
     */
    public function save(): void {
        $this->load->language('extension/oxpay/payment/oxpay');
        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/oxpay/payment/oxpay')) {
            $json['error']['warning'] = $this->language->get('error_permission');
        }

        $apiUrl = isset($this->request->post['payment_oxpay_api_url'])
            ? trim((string) $this->request->post['payment_oxpay_api_url'])
            : '';

        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            $json['error']['api_url'] = $this->language->get('error_api_url');
        }

        $apiKey = isset($this->request->post['payment_oxpay_api_key'])
            ? trim((string) $this->request->post['payment_oxpay_api_key'])
            : '';

        if ($apiKey === '') {
            $json['error']['api_key'] = $this->language->get('error_api_key');
        }

        if (!$json) {
            $post = $this->request->post;
            $post['payment_oxpay_api_url'] = rtrim($apiUrl, '/');
            $custody = isset($post['payment_oxpay_custody_mode']) ? (string) $post['payment_oxpay_custody_mode'] : '';
            if (!in_array($custody, ['', 'non_custodial', 'custodial'], true)) {
                $post['payment_oxpay_custody_mode'] = '';
            }

            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('payment_oxpay', $post);

            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * Create database table on extension installation.
     *
     * @return void
     */
    public function install(): void {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "oxpay_order` (
                `oxpay_order_id` INT(11) NOT NULL AUTO_INCREMENT,
                `order_id` INT(11) NOT NULL,
                `invoice_code` VARCHAR(128) NOT NULL DEFAULT '',
                `status` VARCHAR(32) NOT NULL DEFAULT 'PENDING',
                `tx_hash` VARCHAR(255) NOT NULL DEFAULT '',
                `date_added` DATETIME NOT NULL,
                `date_modified` DATETIME NOT NULL,
                PRIMARY KEY (`oxpay_order_id`),
                KEY `idx_order_id` (`order_id`),
                KEY `idx_invoice_code` (`invoice_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        ");
    }

    /**
     * Drop database table on extension uninstallation.
     *
     * @return void
     */
    public function uninstall(): void {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "oxpay_order`");
    }
}
