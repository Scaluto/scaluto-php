<?php

declare(strict_types=1);

namespace Scaluto\Tests\Helpers;

use Scaluto\Exception\ConnectionException;
use Scaluto\Http\HttpResponse;
use Scaluto\Http\TransportInterface;

/**
 * A {@see TransportInterface} that never touches the network: it returns
 * pre-queued {@see HttpResponse}s (or throws a pre-queued exception) in
 * order, and records every call it received so a test can assert on the
 * method/URL/headers/body the HTTP layer actually sent.
 */
final class FakeTransport implements TransportInterface
{
    /** @var list<HttpResponse|\Throwable> */
    private array $queue = [];

    /** @var list<array{method: string, url: string, headers: array<string, string>, body: array|string|null, timeoutMs: int}> */
    public array $calls = [];

    public function enqueue(HttpResponse|\Throwable $response): static
    {
        $this->queue[] = $response;

        return $this;
    }

    public function enqueueJson(int $status, array $body, array $headers = []): static
    {
        return $this->enqueue(new HttpResponse($status, $this->normalizeHeaders($headers), json_encode($body, JSON_THROW_ON_ERROR)));
    }

    public function enqueueEmpty(int $status, array $headers = []): static
    {
        return $this->enqueue(new HttpResponse($status, $this->normalizeHeaders($headers), ''));
    }

    public function send(string $method, string $url, array $headers, array|string|null $body, int $timeoutMs): HttpResponse
    {
        $this->calls[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body, 'timeoutMs' => $timeoutMs];

        if ($this->queue === []) {
            throw new \RuntimeException('FakeTransport: no more queued responses for ' . $method . ' ' . $url);
        }

        $next = array_shift($this->queue);
        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next;
    }

    public function lastCall(): array
    {
        if ($this->calls === []) {
            throw new \RuntimeException('FakeTransport received no calls.');
        }

        return $this->calls[array_key_last($this->calls)];
    }

    public function callCount(): int
    {
        return \count($this->calls);
    }

    /** @param array<string, string> $headers */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower($name)] = $value;
        }

        return $normalized;
    }
}
