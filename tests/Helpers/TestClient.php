<?php

declare(strict_types=1);

namespace Scaluto\Tests\Helpers;

use Scaluto\Client;

/** Builds a {@see Client} wired to a {@see FakeTransport} and a no-op sleeper, so tests never touch the network or spend real wall-clock time on retry/poll backoff. */
final class TestClient
{
    public static function create(?FakeTransport $transport = null, array $overrides = []): array
    {
        $transport ??= new FakeTransport();
        $client = new Client(
            apiKey: $overrides['apiKey'] ?? 'scl_test_123',
            baseUrl: $overrides['baseUrl'] ?? 'https://api.scaluto.test/v1',
            timeoutMs: $overrides['timeoutMs'] ?? 5_000,
            maxRetries: $overrides['maxRetries'] ?? 2,
            defaultHeaders: $overrides['defaultHeaders'] ?? [],
            transport: $transport,
            sleeper: static function (int $ms): void {
                // No-op: tests never wait for real backoff delays.
            },
        );

        return [$client, $transport];
    }
}
