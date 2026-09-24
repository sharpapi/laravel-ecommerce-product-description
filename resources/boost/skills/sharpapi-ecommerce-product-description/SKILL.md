---
name: sharpapi-ecommerce-product-description
description: Generate a detailed marketing product description via SharpAPI (sharpapi/laravel-ecommerce-product-description). Use when writing product descriptions or catalogue copy with AI, or when code touches EcommerceProductDescriptionService, generateProductDescription(), fetchResults() or config/sharpapi-ecommerce-product-description.php.
---

# SharpAPI E-commerce Product Description (`sharpapi/laravel-ecommerce-product-description`)

Writes a detailed marketing description for a product from its data. The package is a thin Laravel wrapper around `sharpapi/php-core`: one service class (`SharpAPI\EcommerceProductDescription\EcommerceProductDescriptionService`), one config file, no facade and no container binding. Requires `sharpapi/php-core` ≥ 1.4.1 (pulled in by v1.1.0 of this package).

## When to use this skill

- Generating product descriptions or long-form catalogue copy with AI.
- Writing or reviewing code that calls `EcommerceProductDescriptionService::generateProductDescription()` or `fetchResults()`, or reads `config('sharpapi-ecommerce-product-description.*')`.
- Moving a SharpAPI call out of a web request into a queued job, or writing tests around it.

## Install / wiring checklist

1. `composer require sharpapi/laravel-ecommerce-product-description`. `SharpAPI\EcommerceProductDescription\EcommerceProductDescriptionProvider` is auto-discovered; it only merges and publishes config.
2. Set `SHARP_API_KEY` in `.env`. The service constructor throws `InvalidArgumentException` when the key is empty, so resolving the service without a key fails at once (in tests too).
3. Optional: `php artisan vendor:publish --tag=sharpapi-ecommerce-product-description` copies `config/sharpapi-ecommerce-product-description.php`. Only publish it if you need per-package overrides; the env keys below already work without it.
4. Get the service by type-hinting `EcommerceProductDescriptionService` (constructor or `handle()` injection) or `app(EcommerceProductDescriptionService::class)`. `new EcommerceProductDescriptionService()` works too (no constructor args) but tests can't swap it with `$this->mock()`.

## API & config reference

### Config: `config/sharpapi-ecommerce-product-description.php`

| Key | Env | Default | Effect |
|---|---|---|---|
| `api_key` | `SHARP_API_KEY` | none | Required. |
| `base_url` | `SHARP_API_BASE_URL` | `https://sharpapi.com/api/v1` | API base URL. |
| `api_job_status_polling_wait` | `SHARP_API_JOB_STATUS_POLLING_WAIT` | `180` | Seconds `fetchResults()` keeps polling before it throws `ApiException`. |
| `api_job_status_polling_interval` | `SHARP_API_JOB_STATUS_POLLING_INTERVAL` | `10` | Seconds between status checks when the API sends no `Retry-After` header, or always when the next key is `true`. |
| `api_job_status_use_polling_interval` | `SHARP_API_JOB_STATUS_USE_POLLING_INTERVAL` | `false` | `true` ignores `Retry-After` and polls every `api_job_status_polling_interval` seconds. Applied since v1.1.0; older versions ignored it. |

The other `sharpapi/laravel-*` wrappers read the same `SHARP_API_*` env keys, so one `.env` block configures all of them. The service also inherits the php-core setters (`setApiJobStatusPollingWait()`, `setApiJobStatusPollingInterval()`, `setUseCustomInterval()`) for per-instance overrides.

### Submit: `generateProductDescription()`

```php
public function generateProductDescription(
    string $productData,
    ?string $language = 'English',
    ?int $maxQuantity = null,
    ?int $maxLength = null,
    ?string $voiceTone = null,
    ?string $context = null
): string
```

| Parameter | Type | Default | Meaning |
|---|---|---|---|
| `$productData` | `string` | (required) | Product name plus as many attributes as you have (specs, features). Sent as `content`. |
| `$language` | `?string` | `'English'` | Output language as a full English name ("English", "German"), not an ISO code. Unlike most SharpAPI wrappers this one defaults to `'English'`. |
| `$maxQuantity` | `?int` | `null` | Sent as `max_quantity`. The package does not document its effect on a description. |
| `$maxLength` | `?int` | `null` | Length limit for the description, sent as `max_length`. The package does not state the unit. |
| `$voiceTone` | `?string` | `null` | Free-text tone for the generated copy, e.g. "Professional", "Friendly", "Tech-savvy". Sent as `voice_tone`. |
| `$context` | `?string` | `null` | Extra free-text instructions or background that steer the output. Sent as `context`. |

Sends `POST /ecommerce/product_description` and returns the job's **status URL** (a string), not the result.

### Collect: `fetchResults()`

```php
public function fetchResults(string $statusUrl): \SharpAPI\Core\DTO\SharpApiJob
```

Blocks and polls until the job is `success` or `failed`, honouring `Retry-After` and the polling wait. `SharpApiJob` has public `id`, `type`, `status` (a plain string) and `?stdClass $result`, plus `getResultJson()`, `getResultArray()` (shallow) and `getResultObject()`.

### Result

- The package does not document the result shape (it has no README example or tests). Log `$job->getResultJson()` once against the real API and code against what you see; do not guess field names.

### Exceptions

- `InvalidArgumentException`: empty `SHARP_API_KEY`, thrown by the service constructor.
- `SharpAPI\Core\Exceptions\ApiException`: polling ran past `api_job_status_polling_wait`, or HTTP 429 retries ran out.
- `GuzzleHttp\Exception\ClientException` (4xx such as 401 bad key or 422 validation) and other `GuzzleHttp\Exception\GuzzleException`s (5xx, network): from either call.
- A job that finishes with status `failed` does **not** throw. See Gotchas.

## Recipes

### Queued job (the default way to call it)

```php
<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use SharpAPI\Core\Enums\SharpApiJobStatusEnum;
use SharpAPI\EcommerceProductDescription\EcommerceProductDescriptionService;

class GenerateProductDescription implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Must exceed SHARP_API_JOB_STATUS_POLLING_WAIT (180 s by default) plus request time.
    public int $timeout = 300;

    // Every retry submits a new SharpAPI job and spends quota again.
    public int $tries = 1;

    public function __construct(public string $productData) {}

    public function handle(EcommerceProductDescriptionService $service): void
    {
        $statusUrl = $service->generateProductDescription(
            $this->productData,
            maxLength: 800,
            voiceTone: 'Professional',
        );

        $job = $service->fetchResults($statusUrl);

        if ($job->status !== SharpApiJobStatusEnum::SUCCESS->value) {
            Log::warning('SharpAPI generateProductDescription failed', ['job_id' => $job->id, 'status' => $job->status]);

            return;
        }

        $result = json_decode($job->getResultJson(), true);

        // ... persist $result
    }
}
```

Dispatch it with `GenerateProductDescription::dispatch(...)`. The worker's `--timeout` (or the Horizon supervisor `timeout`) and the queue connection's `retry_after` must both be at least the job's `$timeout`. Otherwise the worker kills the job mid-poll, or a second worker picks it up and submits it again.

### Reading the result

```php
$result = json_decode($job->getResultJson(), true); // inspect once; shape is not documented in the package
```

## Gotchas

1. `fetchResults()` already blocks and polls, up to `api_job_status_polling_wait` seconds, and honours `Retry-After`. Never write your own `while ($job->status === 'pending')` loop or call `fetchResults()` repeatedly.
2. A failed job does not throw. Compare `$job->status` with `SharpApiJobStatusEnum::SUCCESS->value` (`SharpAPI\Core\Enums\SharpApiJobStatusEnum`, values `new`, `pending`, `failed`, `success`) before reading the result. A failed job's `$result` carries no usable payload, so `->field` access on it gives undefined-property warnings and `null`s.
3. Never call `fetchResults()` inside an HTTP request, Nova action or Livewire action that runs synchronously: it can block for minutes. Use a queued job whose `$timeout` exceeds the polling wait. Keep `$tries` low (1-2), because each retry re-submits and burns quota. Worker/Horizon `timeout` and `retry_after` must be ≥ the job `$timeout`.
4. For reliable arrays use `json_decode($job->getResultJson(), true)`. `getResultArray()` only converts the top level, so nested values stay `stdClass`, and a list result comes back as an object with numeric keys.
5. Language and voice tone are free-text full names ("English", "Spanish", "Professional"), not ISO or locale codes. Passing `en` or an enum `->value` gives unpredictable output; pass a human label.

## Testing

`Http::fake()` does **not** intercept this package: php-core sends requests through its own Guzzle client. Mock the service instead. That only works when your code resolves it from the container (DI or `app()`), not with `new`.

```php
use Mockery\MockInterface;
use SharpAPI\Core\DTO\SharpApiJob;
use SharpAPI\EcommerceProductDescription\EcommerceProductDescriptionService;

$this->mock(EcommerceProductDescriptionService::class, function (MockInterface $mock) {
    $mock->shouldReceive('generateProductDescription')->once()->andReturn('https://sharpapi.com/api/v1/job/status/test-job');
    $mock->shouldReceive('fetchResults')->once()->andReturn(new SharpApiJob(
        id: 'test-job',
        type: 'test',
        status: 'success',
        result: (object) json_decode(json_encode([/* mirror the result shape you logged from the real API */])),
    ));
});
```

- Also cover the failure branch: return a `SharpApiJob` with `status: 'failed'` and `result: null`, and assert nothing gets persisted.
- The real constructor needs a non-empty key. Set `SHARP_API_KEY` (any value) in `phpunit.xml` if a test resolves the real service.
- Queue tests: `Queue::fake()` plus `Queue::assertPushed(GenerateProductDescription::class)`, then test `handle()` separately with the mocked service.
