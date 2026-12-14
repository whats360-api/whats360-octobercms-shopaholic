# Whats360 Order Alerts for Shopaholic

Connects Lovata Shopaholic orders to the Whats360 Order Alerts base plugin. The adapter listens for created orders and mapped status changes. It has no independent credential settings, queue, or message log.

## Features

- Order created, confirmed, shipped, delivered, cancelled, and refunded events. Creation comes from the adapter; status alerts follow the store status map.
- Free-text messages with order placeholders, sent through the connected device session, not WhatsApp Cloud API.
- The base plugin provides a retry queue, read-only log, and in-plugin guide. This integration does not manage inventory, payments, shipping, refunds, or receipts.

## Requirements

Tested on October CMS 4.4.15. Requires October CMS 4.4, PHP 8.2 or newer, and outbound HTTPS. The base integration requires cURL and a Whats360 account with a connected device. Install [Whats360 Order Alerts](https://github.com/whats360-api/whats360-octobercms-orderalerts), `Lovata.Shopaholic`, and `Lovata.OrdersShopaholic` before installing this adapter.

## Install

1. Download the source package from [dist](dist/). Unpack the ZIP in the site root so its `plugins/` folder merges with the existing one. For a repository checkout instead, put the source inside `plugins/whats360/shopaholic`.
2. From the October CMS root, run `php artisan october:migrate` and check `php artisan plugin:list`.
3. Set up October's scheduler if you want background processing or retries.

## Configure and use

1. Open **Settings → Whats360 → Whats360 Order Alerts** in the backend. Enter the API token from Whats360 and the device instance ID, not a phone number. Keep the standard HTTPS address and leave local access off for production.
2. Select events and map status codes with `code=event_key` (for example, `processing=order_confirmed`). Use the code from your store and enable the matching switch. A status with no mapping does not send.
3. Add free-text templates if needed. Leaving a template blank uses the default. Do not include private material in the message unless it is meant for that recipient.
4. In a test store, check one approved destination, create an order, and inspect **Whats360 Message Log**. `sent` means API acceptance, not delivery confirmation. To process due queued entries, use `php artisan whats360:alerts:send --limit=25` only after checking who would receive the messages.

![Live, redacted connection settings](docs/images/connection.png)

## Template placeholders

`{order_number}`, `{order_total}`, `{order_currency}`, `{customer_name}`, `{site_name}`, `{order_status}`, `{order_url}`. Known values that are missing render blank; an unknown placeholder stays as typed. The Shopaholic adapter does not provide an order URL. The recipient is sourced from the order, not from the template.

## Troubleshooting and FAQ

| Symptom | What to check |
|---|---|
| No row for a status change | Check whether the status actually changed, then verify the mapping, event switch and adapter dependencies. |
| `skipped` | Check the order phone or its associated customer phone. |
| `queued` | Check the last failure, next attempt and October scheduler. |
| Token or device rejected | Verify the current account and device ID in the service dashboard. Never share the token. |
| External connection denied | Confirm outbound HTTPS is allowed by the host. |
| `sent` but not on the phone | Verify provider inbox and recipient-side delivery separately. Do not assume a duplicate attempt is safe. |

**Does it process stock or payments?** No. **Does the adapter have another settings panel?** No; it uses the base plugin. **Are demo records exported?** No. The ZIP has source files only; the entity JSON describes the package, not customer data.

## Documentation and releases

1. [Manifest](manifest.json)
2. [Arabic screen guide](docs/ar/screens.md) · [English screen guide](docs/en/screens.md)
3. [Arabic illustrated PDF](docs/whats360-shopaholic-ar.pdf) · [Screenshots](docs/images/)
4. [Changelog](CHANGELOG.md) · [Clean export](dist/)

## License and support

[GPL-3.0-or-later](LICENSE.md). Use the repository's Issues tab. Include the October/PHP versions, event, and sanitized error. Do not attach tokens, request URLs containing credentials, phone numbers or full customer logs.
