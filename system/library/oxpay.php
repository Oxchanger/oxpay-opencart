<?php
namespace Opencart\System\Library\Extension\Oxpay;

/**
 * OxPay REST API & HMAC-SHA256 Webhook Client for OpenCart 4.x.
 */
class Oxpay {
    /** @var string */
    private string $apiUrl;

    /** @var string */
    private string $apiKey;

    /**
     * @param string $apiUrl
     * @param string $apiKey
     */
    public function __construct(string $apiUrl = 'https://oxwallet.app', string $apiKey = '') {
        $url          = trim($apiUrl);
        $this->apiUrl = rtrim($url !== '' ? $url : 'https://oxwallet.app', '/');
        $this->apiKey = trim($apiKey);
    }

    /**
     * Create an OxPay invoice via POST /v1/pay/invoices.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     * @throws \RuntimeException
     */
    public function createInvoice(array $payload): array {
        return $this->request('POST', '/v1/pay/invoices', $payload);
    }

    /**
     * Fetch an OxPay invoice via GET /v1/pay/invoices/{invoiceCode}.
     *
     * @param string $invoiceCode
     * @return array<string, mixed>
     * @throws \RuntimeException
     */
    public function getInvoice(string $invoiceCode): array {
        return $this->request('GET', '/v1/pay/invoices/' . rawurlencode($invoiceCode));
    }

    /**
     * Execute HTTP request against OxPay REST API.
     *
     * @param string                    $method
     * @param string                    $path
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     * @throws \RuntimeException
     */
    private function request(string $method, string $path, ?array $body = null): array {
        if ($this->apiKey === '') {
            throw new \RuntimeException('OxPay API Key is not configured.');
        }

        $ch = curl_init($this->apiUrl . $path);
        if ($ch === false) {
            throw new \RuntimeException('Failed to initialize cURL session.');
        }

        $headers = [
            'Accept: application/json',
            'X-OxPay-Key: ' . $this->apiKey,
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if ($body !== null) {
            $headers[]                   = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($body);
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $rawResponse = curl_exec($ch);
        $curlError   = curl_error($ch);
        $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false) {
            throw new \RuntimeException('OxPay connection error: ' . $curlError);
        }

        $decoded = json_decode($rawResponse, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
            $err = (is_array($decoded) && !empty($decoded['error']))
                ? (string) $decoded['error']
                : ('OxPay API returned HTTP ' . $httpCode);
            throw new \RuntimeException($err);
        }

        return $decoded;
    }

    /**
     * Verify HMAC-SHA256 webhook signature and optional replay window.
     *
     * @param string $rawBody
     * @param string $timestamp
     * @param string $signature
     * @param string $secret
     * @param bool   $checkReplay
     * @param int    $tolerance
     * @return array{0: bool, 1: string}
     */
    public static function verifyWebhook(
        string $rawBody,
        string $timestamp,
        string $signature,
        string $secret,
        bool $checkReplay = true,
        int $tolerance = 300
    ): array {
        if ($checkReplay && $timestamp !== '') {
            if (!ctype_digit($timestamp)) {
                return [false, 'Invalid webhook timestamp'];
            }
            $tsInt = (int) $timestamp;
            if ($tsInt > 9999999999) {
                $tsInt = (int) floor($tsInt / 1000);
            }
            if (abs(time() - $tsInt) > max(60, $tolerance)) {
                return [false, 'Webhook timestamp expired'];
            }
        }

        if (trim((string) $secret) === '') {
            return [false, 'Webhook secret is not configured'];
        }
        if ($signature === '' || $timestamp === '') {
            return [false, 'Missing HMAC signature or timestamp'];
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        if (!hash_equals($expected, $signature)) {
            return [false, 'Invalid HMAC signature'];
        }

        return [true, ''];
    }
}
