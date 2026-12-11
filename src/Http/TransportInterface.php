<?php

declare(strict_types=1);

namespace Scaluto\Http;

/**
 * The thing that actually sends one HTTP request and returns the raw
 * response. {@see HttpClient} is the only thing that calls this — it owns
 * retries, redirects, auth headers and JSON (de)serialization; a Transport
 * just moves bytes.
 *
 * The default implementation is {@see CurlTransport}, built on PHP's `curl`
 * extension with zero Composer dependencies. Tests substitute a fake
 * implementation so the full test suite never makes a real network call.
 */
interface TransportInterface
{
    /**
     * @param array<string, string> $headers Header name => value. Never
     *   include a header a CURLOPT_POSTFIELDS array would duplicate (e.g.
     *   Content-Type for multipart — let the transport compute that).
     * @param array<string, mixed>|string|null $body A string body (already
     *   JSON-encoded), an array (multipart fields, including CURLFile/
     *   CURLStringFile entries), or null for no body.
     *
     * @throws \Scaluto\Exception\ConnectionException on a network failure.
     * @throws \Scaluto\Exception\TimeoutException if the request exceeds `$timeoutMs`.
     */
    public function send(string $method, string $url, array $headers, array|string|null $body, int $timeoutMs): HttpResponse;
}
