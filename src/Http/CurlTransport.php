<?php

declare(strict_types=1);

namespace Scaluto\Http;

use Scaluto\Exception\ConnectionException;
use Scaluto\Exception\TimeoutException;

/**
 * The default, zero-Composer-dependency {@see TransportInterface}: a single
 * `curl` call per invocation. Redirects are followed by {@see HttpClient}
 * itself, never by curl (`CURLOPT_FOLLOWLOCATION` stays off) — see the note
 * there on why that's the one safe way to guarantee the `Authorization`
 * header never reaches a different host.
 */
final class CurlTransport implements TransportInterface
{
    public function send(string $method, string $url, array $headers, array|string|null $body, int $timeoutMs): HttpResponse
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new ConnectionException('Failed to initialize a curl handle');
        }

        try {
            $headerLines = [];
            foreach ($headers as $name => $value) {
                $headerLines[] = $name . ': ' . $value;
            }

            $responseHeaders = [];
            $headerCallback = static function ($curlHandle, string $line) use (&$responseHeaders): int {
                $trimmed = trim($line);
                if ($trimmed === '' || !str_contains($trimmed, ':')) {
                    return \strlen($line);
                }
                [$name, $value] = explode(':', $trimmed, 2);
                $name = strtolower(trim($name));
                $value = trim($value);
                $responseHeaders[$name] = isset($responseHeaders[$name]) ? $responseHeaders[$name] . ', ' . $value : $value;

                return \strlen($line);
            };

            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_HEADERFUNCTION => $headerCallback,
                // Redirects are handled by HttpClient, one hop at a time, so the
                // Authorization header can be dropped on a cross-origin hop.
                // Never flip this to true without replicating that check here.
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT_MS => max($timeoutMs, 1),
                CURLOPT_CONNECTTIMEOUT_MS => max(min($timeoutMs, 10_000), 1),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            ]);

            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            } elseif ($method === 'POST' || $method === 'PATCH') {
                // Guarantees a Content-Length: 0 rather than leaving the body
                // ambiguous for a write method sent without one.
                curl_setopt($ch, CURLOPT_POSTFIELDS, '');
            }

            $responseBody = curl_exec($ch);

            if ($responseBody === false) {
                $errno = curl_errno($ch);
                $message = curl_error($ch);
                if ($errno === CURLE_OPERATION_TIMEDOUT) {
                    throw new TimeoutException(sprintf('Request timed out after %dms', $timeoutMs));
                }
                throw new ConnectionException('Connection error: ' . $message);
            }

            /** @var string $responseBody */
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

            return new HttpResponse($status, $responseHeaders, $responseBody);
        } finally {
            curl_close($ch);
        }
    }
}
