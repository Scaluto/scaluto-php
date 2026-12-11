<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;
use Scaluto\Exception\ApiException;
use Scaluto\Exception\ConflictException;
use Scaluto\Exception\InsufficientCreditsException;
use Scaluto\Exception\InvalidRequestException;
use Scaluto\Exception\NotFoundException;
use Scaluto\Exception\PermissionException;
use Scaluto\Exception\RateLimitException;
use Scaluto\Exception\ScalutoException;

$client = new Client();

try {
    $client->renders->create(['template_id' => 999999999]);
} catch (InvalidRequestException $e) {
    // 400 — bad JSON, an unknown field, a malformed modification, ...
    echo "Invalid request" . ($e->getParam() !== null ? " ({$e->getParam()})" : '') . ": {$e->getMessage()}\n";
} catch (NotFoundException $e) {
    // 404 — the template doesn't exist in this workspace.
    echo "Not found: {$e->getMessage()}\n";
} catch (InsufficientCreditsException $e) {
    // 402 — nothing was charged.
    echo "Out of credits: {$e->getMessage()}\n";
} catch (PermissionException $e) {
    // 403 — the key's scopes don't allow this.
    echo "Forbidden: {$e->getMessage()}\n";
} catch (ConflictException $e) {
    // 409 — duplicate external_id, idempotency key reuse with a different body, ...
    echo "Conflict: {$e->getMessage()}\n";
} catch (RateLimitException $e) {
    // 429 — back off for getRetryAfter() seconds.
    echo "Rate limited; retry after {$e->getRetryAfter()}s\n";
} catch (ApiException $e) {
    // Catches every other documented error code (and any new one the API
    // adds later — see docs/api.md#compatibility-promise) by HTTP status.
    echo "API error [{$e->getStatus()}] {$e->getScalutoCode()}: {$e->getMessage()} (request {$e->getRequestId()})\n";
} catch (ScalutoException $e) {
    // A network failure or timeout — no HTTP status or Scaluto error code at all.
    echo "Connection problem: {$e->getMessage()}\n";
}
