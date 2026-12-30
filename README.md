# Laravel ShamCash

Community Laravel SDK for ShamCash / Sand Logix E-Payment API v1.0.0 (2026-06-01). Not an official vendor package.

## Requirements and installation

PHP 8.2+ (64-bit), OpenSSL, Laravel 11/12/13 (subject to framework PHP requirements). Compatibility targets are declared in Composer; framework integration has not been executed in this environment.

Copy this directory into your Laravel application's `packages/shamcash-laravel`, then run from the application root:

```bash
composer config repositories.shamcash path packages/shamcash-laravel
composer require m4dev/shamcash-laravel:@dev
php artisan vendor:publish --tag=shamcash-config
```

The package uses Laravel auto-discovery. It is not published to Packagist. For deployment, commit the package directory or use your own private Composer/VCS repository.

Set server-only environment variables (obtain all three credentials from ShamCash support):

```dotenv
SHAMCASH_BASE_URL=https://your-issued-api-host
SHAMCASH_AGENT_KEY=
SHAMCASH_SECRET_KEY=
SHAMCASH_WEBHOOK_ENABLED=false
```

Use the Base64 secret exactly as issued (it decodes to 32 bytes). Base URL must be HTTPS, without the API endpoint suffix. Keep TLS verification enabled. Never expose credentials, encrypted payloads, or payment URLs in logs. Refresh Laravel's config cache after changes. Keep server time synchronized.

## API coverage

All outbound calls use POST `/api/ElectronicPayment/{endpoint}` with `agentKey` and `encData` JSON fields. Standard responses are cleartext JSON over TLS. Success requires HTTP 200, `result=2500` and `succeeded=true`.

| Method | Endpoint | Success return |
|---|---|---|
| `createBill(CreateBill $request)` | createBill | Bill array |
| `getBillInfo(string $billNo)` | getBillInfo | Bill array |
| `refundBill(RefundBill $request)` | refundBill | Array with nullable `tranId` |
| `getTransactions(?TransactionQuery $query = null)` | getTransactions | Cursor page array |
| `transactions(?TransactionQuery $query = null)` | getTransactions | Lazy generator of individual rows |

Use dependency injection (`ShamCash\Contracts\Gateway`) or the `ShamCash\Facades\ShamCash` facade. Arrays preserve documented response keys and additional fields. PHP decodes response decimal numbers as floats: **do not perform accounting using those floats**. For exact ledger reconciliation at the full DECIMAL(18,2) range, use a lossless decimal JSON parser in a custom `Transport` implementation before production. Requests use validated decimal strings serialized as exact JSON numeric literals, without floating-point conversion.

## Create a bill

```php
use ShamCash\Facades\ShamCash;
use ShamCash\Data\{CreateBill, Amount};
use ShamCash\Enums\Currency;

$bill = ShamCash::createBill(new CreateBill(
    billNo: 'Order-123-1', // persist unique attempt ID before making request
    amount: new Amount('10.50'), // derive from trusted server-side order
    currency: Currency::USD,
    callbackUrl: route('shamcash.webhook'),
    redirectUrl: route('checkout.return'), // define this in your application
    note: 'Order 123',
));
// Persist gateway response and verify it matches the local attempt.
// Validate the returned URL against the provider-approved HTTPS hosts.
return redirect()->away($bill['paymentUrl']);
```

Create bills just when a user clicks Pay. A bill expires after ten minutes. Create a separate bill number per genuinely new attempt. Do not start a new attempt while the old outcome is unknown. Use the system browser rather than a WebView. The return URL is not proof of payment; show local order status there.

Bill fields: `statusId`, `statusName`, `billNo`, `amount`, `currencyId`, `createdDate`, `createdTime`, `tranId`, `paymentUrl`, `rem`, `refunds`. Refund entries contain `tranId`, `amount`, `createdDate`, `createdTime`, `rem`. Dates and times are left as provided; the PDF does not define a timezone.

## Get bill information

```php
$bill = ShamCash::getBillInfo('Order-123-1');
$status = \ShamCash\Enums\BillStatus::from($bill['statusId']);
```

Use a delayed application job once at least ten minutes after creation if the webhook has not arrived. Do not continuously poll. In the case of uncertain create outcome, retry the same bill number and details; if it returns 1704, reconcile that existing bill rather than creating another. Verify bill number, amount and currency against your stored order before making financial state changes.

| ID | Status |
|---|---|
| 1 | Pending |
| 2 | Refunded |
| 3 | Expired |
| 4 | Paid |
| 5 | Partly refunded |

Currency IDs: USD=1, SYP=2.

## Refunds

```php
use ShamCash\Data\{RefundBill, Amount};

// Generate once per refund intent, persist before sending, and reuse on retry.
$key = bin2hex(random_bytes(24));
$refund = ShamCash::refundBill(new RefundBill(
    'Order-123-1', new Amount('2.50'), $key, 'Partial return'
));
$refundTranId = $refund['tranId'];
```

Full and partial refunds use the same endpoint. Currency is inherited. Keys must be 10–100 characters. Never generate a new key for an uncertain refund; retry the identical business payload with the original key. Successful keys permanently map to the original success result for that biller. Failed requests can reuse their key after resolving the cause. Enforce operator authorization, local refund reservations and remaining balance in your application. Provider enforces the aggregate ceiling. A nullable transaction ID must be reconciled, not treated as an independently verified ledger entry.

## Transactions and reconciliation

```php
use ShamCash\Data\TransactionQuery;

$query = new TransactionQuery('2026-05-01', '2026-06-01', 0, 1000);
$page = ShamCash::getTransactions($query);
foreach (ShamCash::transactions($query) as $transaction) {
    // Upsert by agent + tranId; compare with local ledger.
    // Persist checkpoint only after durable processing.
}
```

Page keys: `list`, `hasMore`, `lastReturnedTranId`. Date filters use yyyy-MM-dd or null. Cursor defaults to 0; limit defaults to 500 (10–2500). Each row has `billNo`, `amount`, `currencyId`, `createdDate`, `createdTime`, `tranId`, `tranTypeId`, `tranType`. Type 1 is payment; type 2 is refund. The generator keeps filters fixed and refuses non-advancing cursors. Use a fixed date range for end-of-day or monthly reconciliation; reconcile unmatched entries and refund movements as separate financial records.

## Webhooks

The optional route `POST /api/webhooks/shamcash` is named `shamcash.webhook`. It is not enabled by default. It expects JSON `{ "encData": "..." }`, validates authenticated JWE and time claims, and only accepts paid (4) or expired (3) events. Invalid requests return 400; valid events receive 200 only after the configured handler returns. Handler failures propagate as server failures, not false acknowledgments.

Implement and bind your own handler before setting `SHAMCASH_WEBHOOK_ENABLED=true`:

```php
// App\Providers\AppServiceProvider::register()
$this->app->bind(
    \ShamCash\Contracts\WebhookHandler::class,
    \App\Payments\ShamCashWebhookHandler::class,
);
```

Example durable inbox approach (adapt to your database):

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
                'bill_no' => $event->billNo,
                'tran_id' => $event->tranId,
                'status_id' => $event->status->value,
            ]], ['event_key'], ['event_key']);
        });
    }
}
```

Create this table in your application with a unique `event_key` (64 characters), string `bill_no`, nullable signed bigint `tran_id`, integer `status_id` and a nullable processing timestamp. The example is for a single agent. For multiple agents, namespace the unique key and use separate verifier credentials. Use a scheduled inbox consumer with a transactional row lock, local order/bill lookup, unique provider transaction ID and atomic order transition + processed timestamp. Fulfillment must be idempotent and use a durable outbox if external side effects are involved. Do not overwrite a paid/refunded bill with expired or stale paid notifications. Investigate unknown bills or conflicting states. Webhooks do not contain amount or currency, so verify against the persisted trusted bill or reconcile when necessary. Return HTTP 200 within ten seconds. Do not depend on a retry of an expired JWE: fallback reconciliation remains required. The package deliberately does not own your order schema, create inbox tables automatically or promise exactly-once processing. Configure HTTPS and request size/rate limits at the edge; do not apply browser session authentication or CSRF to this server-to-server route.

For custom routing, inject `ShamCash\Webhooks\WebhookVerifier` and call `verify($token)` before processing. `eventKey()` uses bill number, status and transaction ID, independent of token nonce/time.

## Errors

Catch `ShamCash\Exceptions\ApiException` for business failures and inspect `$e->result` or `$e->resultCode()`. `TransportException` exposes nullable `httpStatus` (network failure, 400, 404, 415, 500, 502, etc.). `ProtocolException` indicates an invalid response. `InvalidToken` is used for JWE verification errors. Invalid input throws `InvalidArgumentException`. No automatic retries: the application must control uncertain financial outcomes.

| Code | Meaning |
|---|---|
|1000|General error|
|1304|Insufficient balance|
|1322|Receiver blocked|
|1700|Custom validation error|
|1701|Invalid agent key|
|1702|Inactive agent|
|1703|Bill not found|
|1704|Bill already exists|
|1705|Invalid encrypted data|
|1706|Account blocked|
|1707|Original bill not paid|
|1708|Refund exceeds remaining balance|
|2500|Success|

## Architecture

```text
Facade / application
        -> Gateway contract -> ShamCashClient
            -> Transport contract -> LaravelTransport -> Laravel HTTP client
                                  -> Payload serializer -> Jwe
Incoming webhook -> WebhookController -> WebhookVerifier -> Jwe
                                    -> application WebhookHandler
```

Request DTOs and backed enums isolate gateway rules. Transport and business API are separated for testability; response arrays intentionally preserve the wire format. JWE uses `dir` / `A256GCM` / `cty=json`, random 96-bit IV, 128-bit tag, encoded header as AAD, empty encrypted key segment and unpadded Base64URL. Request `iat` and `exp` are injected automatically (default 300 seconds). Webhook verification rejects expired tokens, future issuance beyond configured skew and lifetimes over five minutes. JWE alone does not provide durable replay deduplication.

## Testing

Run `php tests/run.php` or `composer test`. The dependency-free suite checks JWE, amounts, DTO validation, endpoint mapping, webhook validation and pagination using a fake transport. For Laravel integration, add application tests with `Http::fake()` and `Http::preventStrayRequests()`, test the service provider/route and verify database concurrency. No live credentials are bundled. Obtain sandbox credentials and base URL from support. The PDF specifies sandbox confirmation code `000000`; never use this as a production credential. Test paid/expired callbacks, duplicate delivery, wrong keys, refund retries, timeouts, 1704 recovery and cursor reconciliation before going live.

Source: supplied ShamCash E-Payment Document v1.0.0, sections 4–12. The gateway's sandbox and Laravel dependency integration have not been verified here.

## Installation directly from GitHub

After the repository has been published, run from your Laravel application:

```bash
composer config repositories.shamcash vcs https://github.com/m4dev/shamcash-laravel.git
composer require m4dev/shamcash-laravel:dev-main
```

After tagging a stable release and registering the package on Packagist, use `composer require m4dev/shamcash-laravel`.
