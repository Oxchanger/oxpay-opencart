<?php
// Heading
$_['heading_title']               = 'OxPay Crypto Payment Gateway';

// Text
$_['text_extension']              = 'Extensions';
$_['text_success']                = 'Success: You have modified OxPay Crypto Payment Gateway settings!';
$_['text_edit']                   = 'Edit OxPay Crypto Payment Gateway';
$_['text_custody_default']        = 'Use Store Default';
$_['text_custody_non_custodial']  = 'Non-Custodial (Direct to Merchant Wallet)';
$_['text_custody_custodial']      = 'Custodial (OxPay Merchant Vault)';

// Entry
$_['entry_title']                 = 'Checkout Title';
$_['entry_api_url']               = 'OxPay API Base URL';
$_['entry_api_key']               = 'OxPay API Key (X-OxPay-Key)';
$_['entry_webhook_secret']        = 'Webhook Secret (HMAC-SHA256)';
$_['entry_webhook_url']           = 'Webhook URL (Read-Only)';
$_['entry_custody_mode']          = 'Custody Mode Override';
$_['entry_replay_protection']     = 'Webhook Replay Protection';
$_['entry_pending_status']        = 'Pending Order Status';
$_['entry_paid_status']           = 'Paid Order Status';
$_['entry_partial_status']        = 'Partially Paid Order Status';
$_['entry_canceled_status']       = 'Expired / Failed Order Status';
$_['entry_geo_zone']              = 'Geo Zone';
$_['entry_status']                = 'Status';
$_['entry_sort_order']            = 'Sort Order';

// Help
$_['help_api_url']                = 'Default: https://oxwallet.app';
$_['help_api_key']                = 'Paste your Live (oxp_live_...) or Sandbox (oxp_test_...) API key from OxWallet Merchant Hub (https://oxwallet.app/oxpay).';
$_['help_webhook_url']            = 'Copy this URL into your OxPay Merchant Hub webhook settings and click Test Webhook.';
$_['help_replay_protection']      = 'Reject incoming webhooks whose X-OxPay-Timestamp is older than 5 minutes.';

// Error
$_['error_permission']            = 'Warning: You do not have permission to modify OxPay Crypto Payment Gateway!';
$_['error_api_url']               = 'Please enter a valid OxPay API Base URL!';
$_['error_api_key']               = 'OxPay API Key is required!';
