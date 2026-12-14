# Screen and action reference

## Backend navigation

![Backend navigation](../images/navigation.png)

Use **Whats360 → Usage Guide** to read the built-in guide, or **Whats360 → Message Log** for the read-only log. Under **Settings → Whats360**, open **Whats360 Order Alerts** for configuration. The Shopaholic adapter uses these screens; it does not add a second set of credentials or settings.

## Shopaholic orders

![Live order list with customer fields redacted](../images/orders.png)

The **Create** action belongs to Shopaholic and can produce an alert; use only an isolated test store. Search and Status filter the order list. Match the order reference and status to the log. The adapter listens for the Shopaholic order-created event and checks for changed status IDs during model updates. Saving other order fields does not trigger a status event.

## Connection

![Connection fields](../images/connection.png)

| Control | Use |
|---|---|
| API token | Enter the token from your Whats360 account when setting up or replacing the credential. Never publish it or share request URLs that include it. |
| Device | The device instance ID from the Whats360 dashboard, not its phone number. |
| Service address | The trusted HTTPS API base URL. The default is `https://whats360.live/api/v1`. Do not include credentials in the address field. |
| Country code | If set, replaces the leading zero in a local number with the country code. Non-digits are stripped; this does not verify that a number is registered. |
| Allow a local service address | For isolated testing only; leave off in production. |
| Timeout (seconds) | Maximum wait for an API attempt, default 20 seconds. |

## Delivery

![Delivery fields](../images/delivery.png)

**Send immediately** tries the API in the order event flow. With it off, the scheduler processes queued alerts. **Attempts per message** limits total attempts (default 3). **Minutes between attempts** is the base delay (default 5); after a failure, the wait is the base multiplied by attempts made. In the site root, `php artisan whats360:alerts:send --limit=25` processes due entries; check the recipients before using it. The command runs every minute when the October scheduler runs. It picks due rows by ascending ID. The command's failed counter includes attempts that may be retried. The duplicate guard reuses queued or sent rows with identical event, order number, normalized recipient and rendered text; it does not guarantee exactly-once delivery.

## Events and message fields

![Event switches](../images/events.png)

| Switch and corresponding template | Event key and behavior |
|---|---|
| Order created | `order_created`: raised when the Shopaholic creation event is fired; enabled by default. |
| Order confirmed | `order_confirmed`: a changed status maps to confirmation. |
| Order shipped | `order_shipped`: a status maps to shipping; does not arrange shipping. |
| Order delivered | `order_delivered`: a status maps to order delivery, not message delivery. |
| Order cancelled | `order_cancelled`: a status maps to cancellation; does not void payment. |
| Order refunded | `order_refunded`: a status maps to refund; does not move funds. |

Each switch allows the matching event to queue an alert. Each template field sets that event's text. A blank field selects the built-in template. A dispatch takes a snapshot; editing a template does not change text already queued.

![Message template fields](../images/templates.png)

| Placeholder | Value |
|---|---|
| `{order_number}` | Store order reference. |
| `{order_total}` | Order total with two decimals and no currency symbol. |
| `{order_currency}` | Currency code where available. |
| `{customer_name}` | Order name or related customer name. |
| `{site_name}` | Site name or application name. |
| `{order_status}` | Status code or fallback name. |
| `{order_url}` | Order link if the adapter provides it; currently blank in Shopaholic. |

A known missing value renders blank, while an unknown placeholder is left as typed. A phone number is not a placeholder: the adapter reads the order phone, then the customer account's phone. Templates are free text from the device session, not WhatsApp Cloud API templates.

## Status mapping and form actions

![Status map and form controls](../images/mapping.png)

Enter one `code=event_key` mapping per line, using your store's code. Example: `processing=order_confirmed`. Blank lines, comments beginning with `#`, and unknown event keys are ignored. A code with multiple valid mappings uses the last one. Unmapped statuses and disabled events create no status alert. **Save** keeps the form open; **Save & Close** returns after saving; **Cancel** leaves without saving current edits; **Reset to Default** restores defaults. Confirm the consequences before resetting a configured store.

## Message log

![Redacted message log](../images/message-log.png)

| Column | Meaning |
|---|---|
| ID / Queued at | Internal log row identifier and time of queueing. |
| Event / Order | Trigger key and store order reference. |
| Recipient | Destination after number cleanup. |
| Status / Attempts | Queue state and attempts already made. |
| HTTP / Message / Reason | Service HTTP response, rendered text, and available error information. |

The log shows 30 rows per page and sorts by descending ID by default. Click a sortable column header to change the order. `queued` is waiting, `sent` means the service accepted the send request, `failed` means retry attempts ran out, and `skipped` means no usable recipient was supplied. `sent` and HTTP 200 are not proof of delivery or read status. The log does not support editing, deleting or resending an alert.

## In-plugin guide

![Live usage guide](../images/usage-guide.png)

Open it from **Whats360** in the backend. It is read-only and links to the detailed Arabic PDF. The Arabic text and labels published in the demo may differ from the code package's menu labels.

## Common problems and FAQ

| Symptom | Check first |
|---|---|
| No row on a new order | Check adapter dependencies, event switch, and the store flow that creates the order. |
| No row on a status change | Check the actual old and new statuses, the code, the mapping and the switch. |
| Skipped | Check the order's phone source. Use only an authorized test destination. |
| Queued indefinitely | Check the scheduler, next attempt and last error. |
| Token rejected | Verify the current account token in the Whats360 dashboard. Do not log it. |
| Instance not found | Check the device ID and status in Whats360. |
| cURL error 7 | Check outbound HTTPS on the host. Do not bypass the transport checks. |
| Accepted, no message on the phone | Check the service inbox and confirm receipt independently. Avoid blind duplicates. |

**Can this handle stock or payments?** No. **Does it need Shopaholic?** Only the Shopaholic adapter does; other adapters can dispatch independently. **Can I share the log?** Share only redacted excerpts, without client, message, token or device data. **Does the export include settings or orders?** No, it contains software and metadata only.
