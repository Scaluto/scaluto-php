# Scaluto PHP SDK

The official PHP SDK for [Scaluto](https://scaluto.com): render images from
templates, generate multi-page documents, manage templates and assets, run
workflows and bulk jobs, read usage and billing, and subscribe to webhooks —
all from your own server.

[![CI](https://github.com/Scaluto/scaluto-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Scaluto/scaluto-php/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/scaluto/scaluto.svg)](https://packagist.org/packages/scaluto/scaluto)

Full API reference: **[scaluto.com/docs](https://scaluto.com/docs)**

## Quick start

```bash
composer require scaluto/scaluto
```

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Scaluto\Client;

$client = new Client(apiKey: getenv('SCALUTO_API_KEY'));

$render = $client->renders->create([
    'template_id' => 12, // the number shown in the editor's API tab, or the template's UUID
    'modifications' => [
        'title' => ['text' => 'Launch day', 'color' => '#ffffff', 'font_size' => 64],
    ],
]);

echo $render->url; // https://api.scaluto.com/v1/files/...
```

## Table of contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Authentication](#authentication)
- [Client initialization and configuration](#client-initialization-and-configuration)
- [Rendering images](#rendering-images)
- [Generating documents](#generating-documents)
- [Template management](#template-management)
- [Asset management](#asset-management)
- [Workflows](#workflows)
- [Bulk generation](#bulk-generation)
- [Pagination](#pagination)
- [Async operations and polling](#async-operations-and-polling)
- [Idempotency](#idempotency)
- [Error handling](#error-handling)
- [Webhook signature verification](#webhook-signature-verification)
- [Other resources](#other-resources)
- [Generated types](#generated-types)
- [Examples](#examples)
- [Contributing](#contributing)
- [License](#license)
- [Support](#support)

## Requirements

- PHP **8.1 or later**.
- The `curl` and `json` extensions (both bundled with PHP by default).
- No required Composer dependencies beyond PHP itself — the SDK ships its
  own `curl`-based HTTP transport, so `composer require scaluto/scaluto` is
  all that's needed.

## Installation

```bash
composer require scaluto/scaluto
```

## Authentication

Create an API key under **API keys** in the Scaluto app. A key belongs to
one workspace and, unless restricted, can call everything this SDK exposes
for that workspace — keep it on your server, never in client-side code.

```php
use Scaluto\Client;

// Pass it explicitly...
$client = new Client(apiKey: 'scl_live_...');

// ...or let it fall back to the SCALUTO_API_KEY environment variable.
$client = new Client();
```

The SDK never logs your API key and never includes it in an exception
message — it only ever appears in the `Authorization: Bearer ...` header,
and that header is dropped automatically if a response ever redirects to a
different host (see [`src/Http/HttpClient.php`](src/Http/HttpClient.php)).

## Client initialization and configuration

```php
$client = new Scaluto\Client(
    apiKey: getenv('SCALUTO_API_KEY'),
    baseUrl: 'https://api.scaluto.com/v1', // override if you self-host
    timeoutMs: 60_000, // a sync render can itself wait up to 30s server-side
    maxRetries: 2,      // automatic retries — see "Error handling" below
    defaultHeaders: ['X-My-App' => 'checkout-service'],
);
```

| Parameter | Default | Description |
| --- | --- | --- |
| `apiKey` | `SCALUTO_API_KEY` env var | Your `scl_live_…`/`scl_test_…` key. |
| `baseUrl` | `https://api.scaluto.com/v1` | Point this at your `API_BASE_URL` if you self-host. |
| `timeoutMs` | `60000` | Per-request timeout, in milliseconds. |
| `maxRetries` | `2` | See [Error handling](#error-handling) — only `GET`s, or writes sent with an `Idempotency-Key`, are ever retried automatically. |
| `defaultHeaders` | `[]` | Extra headers sent on every request. |

## Rendering images

```php
$render = $client->renders->create([
    'template_id' => 12,
    'modifications' => [
        'title' => ['text' => 'Launch day', 'color' => '#ffffff', 'font_size' => 64, 'font_family' => 'Inter'],
        'logo' => ['image_url' => 'https://example.com/logo.png', 'href' => 'https://example.com'],
    ],
    'output' => ['format' => 'png'],
    'metadata' => ['order_id' => '8841'],
    'external_id' => 'order-8841',
], ['idempotency_key' => 'order-8841-render']);

echo $render->status;              // "completed" (stills/PDFs are synchronous by default)
echo $render->url;                 // null until completed
echo $render->creditsUsed;          // 1 once completed, 0 while processing or if failed
```

A still or PDF render is synchronous by default and waits up to 30 seconds;
a `gif`, or setting `output.mode => 'async'` / `output.webhook_url`, returns
immediately with `status: "processing"`. Either way, `status: "processing"`
means "ask again" — see [Async operations and polling](#async-operations-and-polling).

```php
$render = $client->renders->retrieve('rnd_5d3a8f0e6b0c4f58');

foreach ($client->renders->list(['status' => 'failed', 'limit' => 20]) as $render) {
    echo $render->id, "\n";
}
```

## Generating documents

A document renders a multi-page template. It is **always asynchronous**:

```php
$document = $client->documents->createAndPoll([
    'template_id' => 'tpl_8f2a...',
    'output' => ['modes' => ['pdf', 'images']],
    'variables' => ['global' => ['company_name' => 'Acme Inc']],
], pollOptions: ['interval_ms' => 2_000, 'timeout_ms' => 120_000]);

match ($document->status) {
    'succeeded' => print($document->outputs->pdfUrl),
    'partial' => print('Some pages failed — see $document->pages'),
    'failed' => print($document->error['message']),
};

// Re-queue only the pages still failed, without touching the pages that already succeeded:
$document = $client->documents->retry($document->id);
```

## Template management

```php
$template = $client->templates->create(['name' => 'Launch announcement', 'html_structure' => $html]);
$template = $client->templates->import(['name' => 'Imported', 'html_structure' => $pastedHtml]);

$draft = $client->templates->generate(['description' => 'A birthday card for a coworker']);
// $draft has no id — nothing was created yet:
$template = $client->templates->create(['name' => $draft->name, 'schema' => $draft->doc]);

$detail = $client->templates->retrieve('tpl_8f2a...'); // includes ->elements and ->pages
$client->templates->update('tpl_8f2a...', ['tags' => ['seasonal']]);
$client->templates->delete('tpl_8f2a...');

foreach ($client->templates->versions->list('tpl_8f2a...') as $version) {
    echo $version->version, ' ', $version->status, "\n";
}
```

## Asset management

```php
$asset = $client->assets->create([
    'file' => file_get_contents('logo.png'), // a string of raw bytes, or an open stream resource
    'filename' => 'logo.png',
    'content_type' => 'image/png',
    'external_id' => 'brand-logo',
]);

// Reference it in a render:
$client->renders->create([
    'template_id' => 12,
    'modifications' => ['logo' => ['image_url' => "asset://{$asset->id}"]],
]);

$asset = $client->assets->retrieve('ast_...'); // ->url is freshly presigned on every call
$client->assets->delete('ast_...');
```

## Workflows

```php
$workflow = $client->workflows->create([
    'name' => 'Daily sales digest',
    'template_id' => 'tpl_8f2a...',
    'trigger' => 'schedule',
    'schedule' => ['cron' => '0 8 * * *'],
    'timezone' => 'America/New_York',
    'destination_webhook_url' => 'https://example.com/hooks/digest',
]);

$run = $client->workflows->runs->triggerAndPoll($workflow->id, ['data' => ['region' => 'EMEA']]);
echo $run->status; // succeeded | partial | failed | skipped

$client->workflows->pause($workflow->id);
$client->workflows->resume($workflow->id);
```

## Bulk generation

```php
$job = $client->bulkJobs->create([
    'file_name' => 'team-badges.csv',
    'csv' => "name,title\nAlice,Engineer\nBob,Designer\n", // 1–500 data rows
    'template_id' => 'tpl_8f2a...',
]);

$job = $client->bulkJobs->update($job->id, ['status' => 'running']);
$job = $client->bulkJobs->complete($job->id);
```

On `/v1` this is a tracking object, not a one-call pipeline — see
docs/api.md#bulk-jobs for what is and isn't available yet (result downloads
aren't).

## Pagination

Every list endpoint the spec documents pagination params for (`limit`,
`starting_after`) returns a `Scaluto\Pagination\Page`:

```php
$page = $client->templates->list(['limit' => 10]);
foreach ($page as $template) { /* just this page */ }

$page->hasMore();     // bool
$next = $page->getNextPage(); // fetch the next page by hand, or null

// Or walk every page automatically, fetched lazily as you consume them:
foreach ($client->templates->list()->items() as $template) { /* every page */ }

$all = $client->templates->list()->toArray(); // collect everything (only when bounded)
```

A handful of endpoints the spec documents with **no** pagination params —
`connections.list()`, `webhooks.list()`, `fonts.list()`, `account.getUsage()`
— return a plain PHP array instead of a `Page`.

## Async operations and polling

Renders, documents, and workflow runs can all finish after their initial
response. Every such resource has a matching `createAndPoll()`/
`triggerAndPoll()` and a standalone `poll()`:

```php
$render = $client->renders->createAndPoll(['template_id' => 12, 'output' => ['format' => 'gif']]);
$document = $client->documents->createAndPoll([...]);
$run = $client->workflows->runs->triggerAndPoll($workflowId);

// Or poll something you already created elsewhere:
$render = $client->renders->poll('rnd_...', pollOptions: ['interval_ms' => 1_000, 'timeout_ms' => 120_000]);
```

Polling stops on the first terminal state — success or failure alike — and
throws `Scaluto\Exception\TimeoutException` if `timeout_ms` elapses first.
Terminal states: `completed`/`failed` for renders, `succeeded`/`partial`/
`failed` for documents, `succeeded`/`partial`/`failed`/`skipped` for
workflow runs.

## Idempotency

Pass `idempotency_key` in the `$options` array (or a
`Scaluto\RequestOptions` instance) on any of the documented creating `POST`s
— `renders.create`, `templates.create`, `templates.import`,
`templates.generate`, `assets.create`, `workflows.create`,
`bulk_jobs.create`, `documents.create`:

```php
$client->renders->create($params, ['idempotency_key' => 'order-8841-render']);
```

A retry with the same key and body within 24 hours replays the original
response instead of doing the work again; the same key with a different
body is a `409 conflict`.

## Error handling

Every exception extends `Scaluto\Exception\ScalutoException`. A request
that reached the API and got a documented error response throws one of:

| Exception | HTTP | `error.code` |
| --- | --- | --- |
| `InvalidRequestException` | 400 | `invalid_request` |
| `AuthenticationException` | 401 | `unauthorized` |
| `InsufficientCreditsException` | 402 | `insufficient_credits` |
| `PermissionException` | 403 | `forbidden` |
| `NotFoundException` | 404 | `not_found` |
| `ConflictException` | 409 | `conflict` |
| `PayloadTooLargeException` | 413 | `payload_too_large` |
| `RateLimitException` | 429 | `rate_limited` |
| `ServerException` | 500/503/504 | `internal_error` / `render_failed` |

All of the above extend `Scaluto\Exception\ApiException`, which carries
`getStatus()`, `getScalutoCode()`, `getParam()`, `getRequestId()` and
`getErrorCode(): ?Scaluto\Exception\ErrorCode`. A network failure or
timeout throws `Scaluto\Exception\ConnectionException` /
`TimeoutException` instead — neither has a status or Scaluto error code.

```php
use Scaluto\Exception\{ApiException, InsufficientCreditsException, RateLimitException};

try {
    $client->renders->create($params);
} catch (InsufficientCreditsException) {
    // nothing was charged
} catch (RateLimitException $e) {
    sleep($e->getRetryAfter() ?? 1);
} catch (ApiException $e) {
    // every other documented code, and any new one the API adds later
    log_error("{$e->getStatus()} {$e->getScalutoCode()}: {$e->getMessage()}");
}
```

Automatic retries are conservative: a `GET` is always retried on a
transient failure (`429`/`500`/`502`/`503`/`504`, or a network error), but a
write is only retried automatically when it carried an `Idempotency-Key` —
retrying any other write would risk duplicating it.

## Webhook signature verification

Scaluto uses **two distinct signing schemes** (see docs/api.md):

1. **Render/document webhooks** (`output.webhook_url`) — signed with the
   API key that created the render/document.
2. **Webhook endpoint deliveries** (`POST /v1/webhooks`) — signed with that
   endpoint's own `whsec_...` secret.

```php
use Scaluto\Webhooks\Signature;
use Scaluto\Webhooks\WebhookSignatureException;

// 1. A render/document's own webhook:
try {
    Signature::verifyRenderWebhook($rawBody, $_SERVER['HTTP_X_SCALUTO_SIGNATURE'], $apiKey);
} catch (WebhookSignatureException $e) {
    http_response_code(400);
    exit;
}

// 2. A subscribed webhook endpoint — pass [old, new] secrets during the
//    24h grace window after rotateSecret():
Signature::verifyEndpointDelivery($rawBody, $_SERVER['HTTP_X_SCALUTO_SIGNATURE'], [$currentSecret, $previousSecret]);
```

Always pass the **raw, unparsed** request body — never a `json_decode`/
`json_encode` round trip, which can change whitespace and break the
byte-for-byte signature match. Both methods use `hash_equals()` (timing-safe)
and reject a timestamp more than 300 seconds old by default
(`toleranceSeconds` to override). See
[`examples/webhook-server.php`](examples/webhook-server.php) for a full
receiver.

## Other resources

```php
$client->account->me();                 // GET /v1/me
$client->account->getPlan();
$client->account->getUsage(['from' => '2026-11-01', 'to' => '2026-11-30']);
$client->account->getCreditsLedger();   // Page
$client->account->listMembers();        // Page — needs the sensitive members:manage scope
$client->account->listAuditLog();       // Page — needs the sensitive audit:read scope

$client->connections->list();           // array — not paginated
$client->connections->test('con_...');

$client->projects->list();              // Page
$client->projects->analytics('prj_...', ['days' => 30]);
$client->folders->list(['project_id' => 'prj_...']);

$client->fonts->list();                 // array — not paginated

$client->events->list(['type' => ['render.completed']]); // Page
$client->events->retrieve('evt_...');

$endpoint = $client->webhooks->create(['url' => $url, 'events' => ['render.*']]);
$client->webhooks->rotateSecret($endpoint->id); // old secret keeps signing for 24h
$client->webhooks->deliveries->list($endpoint->id); // Page
$client->webhooks->deliveries->redeliver($endpoint->id, $deliveryId);

$client->files->retrieve($renderId, $signature); // the bytes behind render->url, if you need them directly
```

## Generated types

`src/Generated/` holds a readonly DTO class for every response schema in
`openapi/openapi.json` (`Scaluto\Generated\Render`, `...\Template`, `...`),
plus a backed `enum` under `src/Generated/Enum/` for every documented status
value. They're produced by `scripts/generate-types.php` and never
hand-edited — see [CONTRIBUTING.md](CONTRIBUTING.md#updating-the-sdk-when-the-api-changes).
Request bodies are plain PHP arrays (documented with a `@param array{...}`
shape on each method), not generated classes — see that same file for why.

## Examples

Runnable scripts under [`examples/`](examples/):

- [`client-init.php`](examples/client-init.php)
- [`render-image.php`](examples/render-image.php)
- [`generate-document.php`](examples/generate-document.php)
- [`retrieve-a-render.php`](examples/retrieve-a-render.php)
- [`list-templates.php`](examples/list-templates.php)
- [`bulk-generation.php`](examples/bulk-generation.php)
- [`workflows.php`](examples/workflows.php)
- [`error-handling.php`](examples/error-handling.php)
- [`webhook-server.php`](examples/webhook-server.php)

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE)

## Support

- Docs: [scaluto.com/docs](https://scaluto.com/docs)
- Issues: [github.com/Scaluto/scaluto-php/issues](https://github.com/Scaluto/scaluto-php/issues)
- Email: [support@scaluto.com](mailto:support@scaluto.com)
