# OxPay Crypto Payment Gateway for OpenCart 4

[![Live Gateway](https://img.shields.io/badge/Live-oxwallet.app%2Foxpay-7c3aed)](https://oxwallet.app/oxpay)
[![Telegram Mini App](https://img.shields.io/badge/Telegram-@OxWalletAppBot-229ED9)](https://t.me/OxWalletAppBot/wallet)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Native **OpenCart 4.x** payment extension for accepting **USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, and BTC** via [OxPay by OxWallet / OxLabs](https://oxwallet.app/oxpay).

## Features

- **Native OpenCart 4.x PSR-4 Architecture:** Includes `install.json`, admin/catalog controllers, models, language files, Twig views, and `system/library/oxpay.php`.
- **Non-Custodial or Custodial Mode:** Settle payments directly into your own wallet or reconcile via OxPay Merchant Vault.
- **HMAC-SHA256 Signed Webhooks:** Verifies `X-OxPay-Signature` and `X-OxPay-Timestamp` with `hash_equals()`, idempotently updates OpenCart order history, and stores the on-chain `txHash`.
- **Flexible Order Status Mapping:** Configure Pending, Paid, Partially Paid, and Expired/Failed order statuses from OpenCart Admin.

## Installation

1. Zip the contents of `oxpay-opencart` as `oxpay.ocmod.zip` (with `install.json` at the root of the archive).
2. In OpenCart Admin, go to **Extensions -> Installer**, upload `oxpay.ocmod.zip`, and click **Install**.
3. Go to **Extensions -> Extensions -> Payments**, install and edit **OxPay Crypto Payment Gateway**.
4. Paste your **API Key (`X-OxPay-Key`)** and **Webhook Secret** from [OxWallet Merchant Hub](https://oxwallet.app/oxpay), set **Status** to Enabled, and save.
5. Copy the read-only **Webhook URL** (`https://yourstore.com/index.php?route=extension/oxpay/payment/oxpay.webhook`) into OxWallet Merchant Hub and click **Test Webhook**.

## Links

- **OxPay Merchant Hub:** https://oxwallet.app/oxpay
- **Telegram Mini App:** https://t.me/OxWalletAppBot/wallet
- **GitHub Repository:** https://github.com/Oxchanger/oxpay-opencart

<!-- oxpay-seo-links-v1 -->
## Merchant Resources & Comparisons

- **Founding 50 Offer (0% up to $10K, then 0.5% flat):** [OxPay Merchant Hub](https://oxwallet.app/oxpay?utm_source=github&utm_campaign=plugin_opencart)
- **Migrating from Custodial Gateways:** [OxPay vs Cryptomus & NOWPayments (No-KYC Comparison)](https://oxwallet.app/cryptomus-alternative?utm_source=github&utm_campaign=plugin_opencart)
- **No-Code Invoices & Telegram Billing:** [Hosted Crypto Payment Links (`/paylink`)](https://oxwallet.app/crypto-payment-links?utm_source=github&utm_campaign=plugin_opencart)
- **Instant Multi-Chain Swaps (USDT, BTC, XMR, TON, SOL):** [No-KYC Crypto Swap](https://oxwallet.app/no-kyc-crypto-swap?utm_source=github&utm_campaign=plugin_opencart)
- **All 25 Official MIT Plugins:** [Oxchanger/oxpay-plugins](https://github.com/Oxchanger/oxpay-plugins)

## License

MIT License — see [LICENSE](LICENSE).
