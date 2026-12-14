# Whats360 Order Alerts for Shopaholic

Connects Shopaholic order events to Whats360 Order Alerts on October CMS. Install the base plugin, Lovata Shopaholic, and Orders for Shopaholic first. The adapter forwards order events to the base plugin. It does not send independently, manage inventory, or process payments.

1. Install this adapter and run `php artisan october:migrate`.
2. In Settings, open **Whats360 → Whats360 Order Alerts**. Configure the API token and connected device ID in the base plugin.
3. Enable the events you want and map your Shopaholic order status codes to those events.
4. Use **Whats360 Message Log** to check API acceptance and troubleshoot alerts. API acceptance is not a delivery receipt.

[English guide](docs/en/screens.md) · [الدليل بالعربية](docs/ar/screens.md)
