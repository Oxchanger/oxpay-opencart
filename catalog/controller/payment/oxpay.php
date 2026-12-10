<?php
namespace Opencart\Catalog\Controller\Extension\Oxpay\Payment;

require_once DIR_EXTENSION . 'oxpay/system/library/oxpay.php';

use Opencart\System\Library\Extension\Oxpay\Oxpay as OxPayClient;

/**
 * Catalog checkout & webhook controller for OxPay Crypto Payment Gateway (OpenCart 4.x).
 */
class Oxpay extends \Opencart\System\Engine\Controller {
    private const PLUGIN_VERSION = '1.0.0';

    /**
     * Render checkout confirmation block.
     *
     * @return string
     */
    public function index(): string {
        $this->load->language('extension/oxpay/payment/oxpay');

        $data['language']    = $this->config->get('config_language');
        $data['confirm_url'] = $this->url->link('extension/oxpay/payment/oxpay.confirm', 'language=' . $this->config->get('config_language'));

        return $this->load->view('extension/oxpay/payment/oxpay', $data);
    }

    /**
     * Create OxPay invoice and return hosted checkout URL as JSON.
     *
     * @return void
     */
    public function confirm(): void {
        $this->load->language('extension/oxpay/payment/oxpay');
        $json = [];

        if (!isset($this->session->data['order_id'])) {
            $json['error'] = $this->language->get('error_order');
        }

        if (!isset($this->session->data['payment_method']) || $this->session->data['payment_method']['code'] !== 'oxpay.oxpay') {
            $json['error'] = $this->language->get('error_payment_method');
        }

        if (!$json) {
            $orderId = (int) $this->session->data['order_id'];
            $this->load->model('checkout/order');
            $orderInfo = $this->model_checkout_order->getOrder($orderId);

            if (!$orderInfo) {
                $json['error'] = $this->language->get('error_order');
            } else {
                $apiUrl      = (string) ($this->config->get('payment_oxpay_api_url') ?: 'https://oxwallet.app');
                $apiKey      = (string) $this->config->get('payment_oxpay_api_key');
                $custodyMode = (string) $this->config->get('payment_oxpay_custody_mode');
                if (!in_array($custodyMode, ['', 'non_custodial', 'custodial'], true)) {
                    $custodyMode = '';
                }

                $amount   = $this->currency->format($orderInfo['total'], $orderInfo['currency_code'], $orderInfo['currency_value'], false);
                $currency = strtoupper((string) $orderInfo['currency_code']);

                $returnUrl  = $this->url->link('extension/oxpay/payment/oxpay.callback', 'language=' . $this->config->get('config_language'), true);
                $cancelUrl  = $this->url->link('extension/oxpay/payment/oxpay.callback', 'action=cancel&language=' . $this->config->get('config_language'), true);
                $webhookUrl = $this->url->link('extension/oxpay/payment/oxpay.webhook', '', true);

                $payload = [
                    'amount'      => number_format((float) $amount, 2, '.', ''),
                    'currency'    => $currency,
                    'orderId'     => (string) $orderId,
                    'title'       => $orderInfo['store_name'] . ' Order #' . $orderId,
                    'custodyMode' => $custodyMode,
                    'returnUrl'   => str_replace('&amp;', '&', $returnUrl),
                    'cancelUrl'   => str_replace('&amp;', '&', $cancelUrl),
                    'webhookUrl'  => str_replace('&amp;', '&', $webhookUrl),
                    'customer'    => [
                        'email' => (string) $orderInfo['email'],
                        'name'  => trim((string) $orderInfo['firstname'] . ' ' . (string) $orderInfo['lastname']),
                    ],
                    'metadata'    => [
                        'platform'      => 'opencart',
                        'pluginVersion' => self::PLUGIN_VERSION,
                    ],
                ];

                try {
                    $client   = new OxPayClient($apiUrl, $apiKey);
                    $response = $client->createInvoice($payload);

                    if (empty($response['invoice']['checkoutUrl'])) {
                        throw new \RuntimeException('OxPay API did not return a checkoutUrl.');
                    }

                    $inv         = $response['invoice'];
                    $invoiceCode = isset($inv['invoiceCode']) ? (string) $inv['invoiceCode'] : '';
                    $checkoutUrl = (string) $inv['checkoutUrl'];

                    $pendingStatusId = (int) ($this->config->get('payment_oxpay_pending_status_id') ?: 1);
                    $this->model_checkout_order->addHistory(
                        $orderId,
                        $pendingStatusId,
                        sprintf('Awaiting OxPay crypto payment (%s).', $invoiceCode),
                        false
                    );

                    $this->load->model('extension/oxpay/payment/oxpay');
                    $this->model_extension_oxpay_payment_oxpay->addTransaction($orderId, $invoiceCode, 'PENDING');

                    $json['redirect'] = $checkoutUrl;
                } catch (\Throwable $e) {
                    $json['error'] = 'OxPay error: ' . $e->getMessage();
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * Handle return / cancel redirect from OxPay hosted checkout.
     *
     * @return void
     */
    public function callback(): void {
        $action = isset($this->request->get['action']) ? (string) $this->request->get['action'] : '';
        if ($action === 'cancel') {
            $this->response->redirect($this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'), true));
            return;
        }

        $this->response->redirect($this->url->link('checkout/success', 'language=' . $this->config->get('config_language'), true));
    }

    /**
     * Handle incoming signed HMAC-SHA256 OxPay webhooks.
     *
     * @return void
     */
    public function webhook(): void {
        $rawBody   = file_get_contents('php://input');
        $rawBody   = is_string($rawBody) ? $rawBody : '';
        $hdrEvent  = isset($_SERVER['HTTP_X_OXPAY_EVENT']) ? trim((string) $_SERVER['HTTP_X_OXPAY_EVENT']) : '';
        $timestamp = isset($_SERVER['HTTP_X_OXPAY_TIMESTAMP']) ? trim((string) $_SERVER['HTTP_X_OXPAY_TIMESTAMP']) : '';
        $signature = isset($_SERVER['HTTP_X_OXPAY_SIGNATURE']) ? trim((string) $_SERVER['HTTP_X_OXPAY_SIGNATURE']) : '';

        $secret      = trim((string) $this->config->get('payment_oxpay_webhook_secret'));
        $checkReplay = (bool) $this->config->get('payment_oxpay_replay_protection');

        [$ok, $err] = OxPayClient::verifyWebhook($rawBody, $timestamp, $signature, $secret, $checkReplay, 300);
        if (!$ok) {
            $this->sendJson(401, ['error' => $err]);
            return;
        }

        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            $this->sendJson(400, ['error' => 'Invalid JSON payload']);
            return;
        }

        $event = !empty($data['event']) ? (string) $data['event'] : $hdrEvent;
        if ($event === 'webhook.test') {
            $this->sendJson(200, [
                'ok'      => true,
                'message' => 'OxPay OpenCart webhook verified',
            ]);
            return;
        }

        $inv         = isset($data['invoice']) && is_array($data['invoice']) ? $data['invoice'] : [];
        $rawOrderId  = isset($inv['externalOrderId']) ? (string) $inv['externalOrderId'] : (isset($inv['orderId']) ? (string) $inv['orderId'] : '');
        $invoiceCode = isset($inv['invoiceCode']) ? (string) $inv['invoiceCode'] : '';
        $orderId     = (int) $rawOrderId;

        $this->load->model('extension/oxpay/payment/oxpay');
        if ($orderId <= 0 && $invoiceCode !== '') {
            $tx = $this->model_extension_oxpay_payment_oxpay->getTransactionByInvoice($invoiceCode);
            if ($tx) {
                $orderId = (int) $tx['order_id'];
            }
        }

        $this->load->model('checkout/order');
        $orderInfo = $orderId > 0 ? $this->model_checkout_order->getOrder($orderId) : [];
        if (!$orderInfo) {
            $this->sendJson(404, ['error' => 'Order not found']);
            return;
        }

        $status   = isset($inv['status']) ? strtoupper((string) $inv['status']) : '';
        $txHash   = isset($inv['txHash']) ? (string) $inv['txHash'] : '';
        $symbol   = isset($inv['symbol']) ? (string) $inv['symbol'] : '';
        $received = isset($inv['receivedCrypto']) ? (string) $inv['receivedCrypto'] : '';

        $this->model_extension_oxpay_payment_oxpay->updateTransaction($orderId, $status, $txHash);

        $pendingStatusId  = (int) ($this->config->get('payment_oxpay_pending_status_id') ?: 1);
        $paidStatusId     = (int) ($this->config->get('payment_oxpay_paid_status_id') ?: 2);
        $partialStatusId  = (int) ($this->config->get('payment_oxpay_partial_status_id') ?: 1);
        $canceledStatusId = (int) ($this->config->get('payment_oxpay_canceled_status_id') ?: 7);
        $currentStatusId  = (int) $orderInfo['order_status_id'];

        if ($status === 'PAID' || $status === 'OVERPAID') {
            if ($currentStatusId !== $paidStatusId) {
                $this->model_checkout_order->addHistory(
                    $orderId,
                    $paidStatusId,
                    sprintf('OxPay confirmed %s %s (%s). Tx: %s', $received, $symbol, $status, $txHash),
                    true
                );
            }
        } elseif ($status === 'PARTIALLY_PAID') {
            $this->model_checkout_order->addHistory(
                $orderId,
                $partialStatusId,
                sprintf('OxPay partial payment received (%s %s). Tx: %s', $received, $symbol, $txHash),
                false
            );
        } elseif ($status === 'EXPIRED' || $status === 'FAILED') {
            if ($currentStatusId === $pendingStatusId || $currentStatusId === 0) {
                $this->model_checkout_order->addHistory(
                    $orderId,
                    $canceledStatusId,
                    sprintf('OxPay crypto invoice %s.', strtolower($status)),
                    false
                );
            }
        }

        $this->sendJson(200, ['ok' => true]);
    }

    /**
     * Send JSON HTTP response with status code.
     *
     * @param int                  $statusCode
     * @param array<string, mixed> $payload
     * @return void
     */
    private function sendJson(int $statusCode, array $payload): void {
        http_response_code($statusCode);
        $this->response->addHeader('Content-Type: application/json; charset=utf-8');
        $this->response->setOutput(json_encode($payload));
    }
}
