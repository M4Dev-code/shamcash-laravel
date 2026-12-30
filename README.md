<div align="center">

# 💳 Laravel ShamCash

**A community Laravel SDK for the ShamCash E-Payment API v1.0.0**

[![Latest Version](https://img.shields.io/packagist/v/m4dev/shamcash-laravel)](https://packagist.org/packages/m4dev/shamcash-laravel)
[![Total Downloads](https://img.shields.io/packagist/dt/m4dev/shamcash-laravel)](https://packagist.org/packages/m4dev/shamcash-laravel)
[![Tests](https://github.com/M4Dev-code/shamcash-laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/M4Dev-code/shamcash-laravel/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-FF2D20?logo=laravel&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

[Installation](#-installation) • [Quick start](#-quick-start) • [Webhooks](#-webhooks) • [Errors](#-error-handling) • [Testing](#-testing)

</div>

> [!NOTE]
> This package talks to the official ShamCash gateway, but it is **not** an official vendor package.

## ✨ Features

- 🧾 Create bills and check their status
- ↩️ Full and partial refunds with idempotency keys
- 📊 Transaction listing with a lazy, cursor-based generator
- 🔐 Encrypted requests (JWE, `A256GCM`)
- 🔔 Verified webhooks for paid and expired bills
- 🧱 Typed request objects, enums and swappable contracts

## 📋 Requirements

- PHP 8.2+ (64-bit) with OpenSSL
- Laravel 11, 12 or 13 (subject to each framework version's PHP requirement)
- Agent key, secret key and base URL issued by ShamCash support

## 📦 Installation

```bash
composer require m4dev/shamcash-laravel
php artisan vendor:publish --tag=shamcash-config
```

The service provider and facade are auto-discovered.

## ⚙️ Configuration

```dotenv
SHAMCASH_BASE_URL=https://your-issued-api-host
SHAMCASH_AGENT_KEY=
SHAMCASH_SECRET_KEY=
SHAMCASH_WEBHOOK_ENABLED=false
```

- Use the Base64 secret exactly as issued (it decodes to 32 bytes).
- The base URL must be HTTPS, without the API endpoint suffix.
- Refresh Laravel's config cache after changes and keep server time synchronized.

> [!CAUTION]
> Keep TLS verification enabled. Never log credentials, encrypted payloads or payment URLs.

## 🚀 Quick start

Use the `ShamCash\Facades\ShamCash` facade, or inject `ShamCash\Contracts\Gateway`.

### Create a bill

```php
use ShamCash\Data\{Amount, CreateBill};
use ShamCash\Enums\Currency;
use ShamCash\Facades\ShamCash;

$bill = ShamCash::createBill(new CreateBill(
    billNo: 'Order-123-1',            // persist this ID before the request
    amount: new Amount('10.50'),      // take it from your server-side order
    currency: Currency::USD,
    callbackUrl: route('shamcash.webhook'), // exists once webhooks are enabled
    redirectUrl: route('checkout.return'),  // define this in your app
    note: 'Order 123',
));

// Save the response, check it matches your order,
// and validate the URL host before redirecting.
return redirect()->away($bill['paymentUrl']);
```

> [!IMPORTANT]
> - A bill expires after **ten minutes**, so create it only when the user clicks Pay.
> - Use a new bill number only for a genuinely new attempt, never while the old outcome is unknown.
> - The return URL is **not** proof of payment. Show your local order status there.
> - Open the payment page in the system browser, not a WebView.

### Get bill information

```php
use ShamCash\Enums\BillStatus;

$bill = ShamCash::getBillInfo('Order-123-1');
$status = BillStatus::from($bill['statusId']);
```

If no webhook has arrived, check once with a delayed job at least ten minutes after creation. Don't poll continuously. If creating a bill had an uncertain outcome, retry with the same number and details; on code `1704`, reconcile the existing bill. Verify bill number, amount and currency against your stored order before changing financial state.

### Refund a bill

```php
use ShamCash\Data\{Amount, RefundBill};

// One key per refund intent: persist it first and reuse it on retry.
$key = bin2hex(random_bytes(24));

$refund = ShamCash::refundBill(new RefundBill(
    'Order-123-1', new Amount('2.50'), $key, 'Partial return'
));

$refundTranId = $refund['tranId']; // may be null: reconcile if so
```

- Currency is inherited from the bill. Keys must be 10–100 characters.
- Never generate a new key for an uncertain refund; resend the identical payload with the original key.
- A successful key is permanently tied to its result. A failed one can be reused once the cause is fixed.
- Enforce operator authorization, refund reservations and remaining balance in your app. The provider enforces the total ceiling.

### List transactions

```php
use ShamCash\Data\TransactionQuery;

$query = new TransactionQuery('2026-05-01', '2026-06-01', 0, 1000);

// One page
$page = ShamCash::getTransactions($query);

// Or every row, fetched lazily
foreach (ShamCash::transactions($query) as $transaction) {
    // Upsert by agent + tranId, then compare with your ledger.
    // Save the checkpoint only after durable processing.
}
```

Dates use `yyyy-MM-dd` or `null`. The cursor defaults to `0` and the limit to `500` (10–2500). Use a fixed date range for daily or monthly reconciliation, and record refunds as separate movements.

## 📚 API reference

| Method | Endpoint | Returns |
|---|---|---|
| `createBill(CreateBill $request)` | `createBill` | Bill array |
| `getBillInfo(string $billNo)` | `getBillInfo` | Bill array |
| `refundBill(RefundBill $request)` | `refundBill` | Array with nullable `tranId` |
| `getTransactions(?TransactionQuery $query = null)` | `getTransactions` | Cursor page |
| `transactions(?TransactionQuery $query = null)` | `getTransactions` | Lazy generator of rows |

All calls are `POST /api/ElectronicPayment/{endpoint}` with `agentKey` and `encData`. Success requires HTTP 200, `result=2500` and `succeeded=true`.

<details>
<summary><strong>Response fields</strong></summary>

<br>

| Response | Fields |
|---|---|
| Bill | `statusId`, `statusName`, `billNo`, `amount`, `currencyId`, `createdDate`, `createdTime`, `tranId`, `paymentUrl`, `rem`, `refunds` |
| Refund entry | `tranId`, `amount`, `createdDate`, `createdTime`, `rem` |
| Transaction page | `list`, `hasMore`, `lastReturnedTranId` |
| Transaction row | `billNo`, `amount`, `currencyId`, `createdDate`, `createdTime`, `tranId`, `tranTypeId`, `tranType` |

Dates and times are returned as provided; no timezone is defined.

</details>

| Bill status | | Currency | | Transaction type | |
|---|---|---|---|---|---|
| `1` | Pending | `1` | USD | `1` | Payment |
| `2` | Refunded | `2` | SYP | `2` | Refund |
| `3` | Expired | | | | |
| `4` | Paid | | | | |
| `5` | Partly refunded | | | | |

> [!WARNING]
> PHP decodes response decimals as floats. **Don't do accounting with them.** For exact reconciliation across `DECIMAL(18,2)`, plug in a custom `Transport` with a lossless decimal JSON parser. Request amounts are sent exactly, without float conversion.

## 🔔 Webhooks

The route `POST /api/webhooks/shamcash` (named `shamcash.webhook`) is **disabled by default**. Bind your handler first, then set `SHAMCASH_WEBHOOK_ENABLED=true`.

```php
// App\Providers\AppServiceProvider::register()
$this->app->bind(
    \ShamCash\Contracts\WebhookHandler::class,
    \App\Payments\ShamCashWebhookHandler::class,
);
```

It accepts `{"encData": "..."}`, verifies the token and its time claims, and handles only paid (`4`) and expired (`3`) events. Invalid requests get `400`. A `200` is sent only after your handler returns.

<details>
<summary><strong>Example handler (durable inbox)</strong></summary>

<br>

```php
namespace App\Payments;

use Illuminate\Support\Facades\DB;
use ShamCash\Contracts\WebhookHandler;
use ShamCash\Webhooks\WebhookEvent;

final class ShamCashWebhookHandler implements WebhookHandler
{
    public function handle(WebhookEvent $event): void
    {
        DB::transaction(function () use ($event) {
            DB::table('shamcash_inbox')->upsert([[
                'event_key' => $event->eventKey(),
                'bill_no'   => $event->billNo,
                'tran_id'   => $event->tranId,
                'status_id' => $event->status->value,
            ]], ['event_key'], ['event_key']);
        });
    }
}
```

Create the table yourself: unique `event_key` (64 chars), string `bill_no`, nullable signed bigint `tran_id`, integer `status_id` and a nullable processed timestamp. For multiple agents, namespace the key and use separate verifier credentials.

</details>

**Production checklist**

- [ ] Process the inbox on a schedule, with a row lock and an order lookup
- [ ] Keep transaction IDs unique and fulfillment idempotent (use an outbox for side effects)
- [ ] Never overwrite a paid or refunded bill with an expired or stale event
- [ ] Verify amount and currency against your stored bill (webhooks include neither)
- [ ] Respond within ten seconds, and keep a reconciliation fallback
- [ ] Set HTTPS, size and rate limits at the edge, with no session auth or CSRF on this route

For custom routing, inject `ShamCash\Webhooks\WebhookVerifier` and call `verify($token)`. `eventKey()` is built from bill number, status and transaction ID. Exactly-once processing is your application's responsibility.

## 🧯 Error handling

| Exception | When |
|---|---|
| `ApiException` | Business failure (see `$e->result` or `$e->resultCode()`) |
| `TransportException` | Network or HTTP failure (nullable `$e->httpStatus`) |
| `ProtocolException` | Invalid response |
| `InvalidToken` | JWE verification failed |
| `InvalidArgumentException` | Invalid input |

Package exceptions live in `ShamCash\Exceptions`. There are **no automatic retries**, so your app stays in control of uncertain financial outcomes.

<details>
<summary><strong>Result codes</strong></summary>

<br>

| Code | Meaning |
|---|---|
| 1000 | General error |
| 1304 | Insufficient balance |
| 1322 | Receiver blocked |
| 1700 | Custom validation error |
| 1701 | Invalid agent key |
| 1702 | Inactive agent |
| 1703 | Bill not found |
| 1704 | Bill already exists |
| 1705 | Invalid encrypted data |
| 1706 | Account blocked |
| 1707 | Original bill not paid |
| 1708 | Refund exceeds remaining balance |
| 2500 | Success |

</details>

## 🏗️ Architecture

```mermaid
flowchart LR
    A[Your app / Facade] --> B[ShamCashClient]
    B --> C[LaravelTransport]
    B --> D[Payload + Jwe]
    C --> E[(ShamCash API)]
    E -. webhook .-> F[WebhookController]
    F --> G[WebhookVerifier]
    F --> H[Your WebhookHandler]
```

<details>
<summary><strong>Encryption details</strong></summary>

<br>

JWE uses `dir` / `A256GCM` / `cty=json`, a random 96-bit IV, a 128-bit tag, the encoded header as AAD, an empty encrypted key segment and unpadded Base64URL. `iat` and `exp` are added automatically (300 seconds by default). Webhook verification rejects expired tokens, future issue times beyond the allowed skew and lifetimes over five minutes. JWE alone does not prevent replays.

</details>

## 🧪 Testing

```bash
composer test
```

The dependency-free suite covers JWE, amounts, DTO validation, endpoint mapping, webhook validation and pagination with a fake transport.

> [!WARNING]
> Sandbox and full Laravel integration have not been verified yet. Test against the ShamCash sandbox before going live: paid and expired callbacks, duplicates, wrong keys, refund retries, timeouts, `1704` recovery and cursor reconciliation.

Request sandbox credentials from ShamCash support. The sandbox confirmation code is `000000`; never use it in production.

## 📄 License

Released under the [MIT License](LICENSE). © 2027 M4Dev-code