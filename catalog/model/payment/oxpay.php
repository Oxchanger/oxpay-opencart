<?php
namespace Opencart\Catalog\Model\Extension\Oxpay\Payment;

/**
 * Catalog model for OxPay Crypto Payment Gateway (OpenCart 4.x).
 */
class Oxpay extends \Opencart\System\Engine\Model {
    /**
     * Return available payment methods for OpenCart 4 checkout.
     *
     * @param array<string, mixed> $address
     * @return array<string, mixed>
     */
    public function getMethods(array $address = []): array {
        $this->load->language('extension/oxpay/payment/oxpay');

        if (!$this->config->get('payment_oxpay_status')) {
            return [];
        }

        if (trim((string) $this->config->get('payment_oxpay_api_key')) === '') {
            return [];
        }

        $geoZoneId = (int) $this->config->get('payment_oxpay_geo_zone_id');
        if ($geoZoneId > 0) {
            $countryId = isset($address['country_id']) ? (int) $address['country_id'] : 0;
            $zoneId    = isset($address['zone_id']) ? (int) $address['zone_id'] : 0;

            $query = $this->db->query(
                "SELECT * FROM `" . DB_PREFIX . "zone_to_geo_zone` WHERE `geo_zone_id` = '" . $geoZoneId . "' AND `country_id` = '" . $countryId . "' AND (`zone_id` = '" . $zoneId . "' OR `zone_id` = '0')"
            );
            if (!$query->num_rows) {
                return [];
            }
        }

        $title = trim((string) $this->config->get('payment_oxpay_title'));
        if ($title === '') {
            $title = $this->language->get('heading_title');
        }

        $optionData['oxpay'] = [
            'code' => 'oxpay.oxpay',
            'name' => $title,
        ];

        return [
            'code'       => 'oxpay',
            'name'       => $title,
            'option'     => $optionData,
            'sort_order' => (int) $this->config->get('payment_oxpay_sort_order'),
        ];
    }

    /**
     * Record a newly created OxPay invoice for an order.
     *
     * @param int    $orderId
     * @param string $invoiceCode
     * @param string $status
     * @return void
     */
    public function addTransaction(int $orderId, string $invoiceCode, string $status): void {
        $this->db->query(
            "INSERT INTO `" . DB_PREFIX . "oxpay_order` SET "
            . "`order_id` = '" . (int) $orderId . "', "
            . "`invoice_code` = '" . $this->db->escape($invoiceCode) . "', "
            . "`status` = '" . $this->db->escape($status) . "', "
            . "`tx_hash` = '', "
            . "`date_added` = NOW(), "
            . "`date_modified` = NOW()"
        );
    }

    /**
     * Update transaction status and txHash on webhook notification.
     *
     * @param int    $orderId
     * @param string $status
     * @param string $txHash
     * @return void
     */
    public function updateTransaction(int $orderId, string $status, string $txHash): void {
        $this->db->query(
            "UPDATE `" . DB_PREFIX . "oxpay_order` SET "
            . "`status` = '" . $this->db->escape($status) . "', "
            . "`tx_hash` = '" . $this->db->escape($txHash) . "', "
            . "`date_modified` = NOW() "
            . "WHERE `order_id` = '" . (int) $orderId . "'"
        );
    }

    /**
     * Lookup transaction record by OxPay invoiceCode.
     *
     * @param string $invoiceCode
     * @return array<string, mixed>
     */
    public function getTransactionByInvoice(string $invoiceCode): array {
        $query = $this->db->query(
            "SELECT * FROM `" . DB_PREFIX . "oxpay_order` WHERE `invoice_code` = '" . $this->db->escape($invoiceCode) . "' ORDER BY `oxpay_order_id` DESC LIMIT 1"
        );
        return is_array($query->row) ? $query->row : [];
    }
}
