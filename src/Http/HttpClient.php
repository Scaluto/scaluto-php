<?php

declare(strict_types=1);

namespace Scaluto\Http;

use Scaluto\Exception\ConnectionException;
use Scaluto\Exception\ExceptionFactory;
use Scaluto\RequestOptions;

/**
 * The HTTP layer: auth, JSON (de)serialization, timeouts, redirects, and a
 * conservative automatic retry policy. This is the only class that talks to
 * a {@see TransportInterface} — resource classes never do, and never see a
 * raw curl handle or response.
 *
 * Retries are deliberately conservative: a `GET` is always safe to retry,
 * but a `POST`/`PATCH`/`DELETE` is only retried automatically when the
 * caller supplied an `Idempotency-Key` — retrying any other write
 * automatically would risk duplicating it (a second render, a second
 * template, …).
 */
final class HttpClient
{
    private const SDK_VERSION = '0.1.0';
    private const MAX_REDIRECTS = 5;
    private const RETRYABLE_STATUSES = [429, 500, 502, 503, 504];

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $timeoutMs,
        private readonly int $maxRetries,
        /** @var array<string, string> */
        private readonly array $defaultHeaders = [],
        private readonly TransportInterface $transport = new CurlTransport(),
        /**
         * Called with a millisecond delay between retry attempts. Defaults to
         * a real `usleep`; tests inject a no-op so the suite doesn't spend
         * real wall-clock time on simulated backoff.
         */
        ?\Closure $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? static function (int $ms): void {
            if ($ms > 0) {
                usleep($ms * 1000);
            }
        };
    }

    private readonly \Closure $sleeper;

    /**
     * JSON in, JSON out — every endpoint except file upload/download.
     *
     * @param array<string, mixed>|null $query
     * @param array<string, mixed>|null $jsonBody
     * @return array{data: mixed, response: HttpResponse}
     */
    public function request(
        string $method,
        string $path,
        ?array $query = null,
        ?array $jsonBody = null,
        array|RequestOptions $options = [],
    ): array {
        $opts = RequestOptions::resolve($options);
        $body = null;
        $headers = [];
        if ($jsonBody !== null) {
            $body = json_encode($jsonBody, JSON_THROW_ON_ERROR);
            $headers['Content-Type'] = 'application/json';
        }

        $response = $this->send($method, $path, $query, $body, $headers, $opts);

        return ['data' => $this->decodeJson($response->body), 'response' => $response];
    }

    /**
     * `multipart/form-data` — only `POST /v1/assets` uses this.
     *
     * @param array<string, string> $fields Non-file form fields.
     * @return array{data: mixed, response: HttpResponse}
     */
    public function requestMultipart(
        string $method,
        string $path,
        array $fields,
        \CURLStringFile $file,
        array|RequestOptions $options = [],
    ): array {
        $opts = RequestOptions::resolve($options);
        $parts = $fields;
        $parts['file'] = $file;

        // No Content-Type header here: the transport (curl) computes the
        // multipart boundary itself from the CURLOPT_POSTFIELDS array.
        $response = $this->send($method, $path, null, $parts, [], $opts);

        return ['data' => $this->decodeJson($response->body), 'response' => $response];
    }

    /** For the one endpoint that returns bytes, not JSON: `GET /v1/files/{id}/{signature}`. */
    public function requestBinary(string $method, string $path, array|RequestOptions $options = []): HttpResponse
    {
        $opts = RequestOptions::resolve($options);

        return $this->send($method, $path, null, null, [], $opts);
    }

    private function decodeJson(string $body): mixed
    {
        if ($body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ConnectionException('Received a response that was not valid JSON: ' . json_last_error_msg());
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed>|null $query
     * @param array<string, mixed>|string|null $body
     * @param array<string, string> $extraHeaders
     */
    private function send(
        string $method,
        string $path,
        ?array $query,
        array|string|null $body,
        array $extraHeaders,
        RequestOptions $opts,
    ): HttpResponse {
        $maxRetries = $opts->maxRetries ?? $this->maxRetries;
        $timeoutMs = $opts->timeoutMs ?? $this->timeoutMs;
        $url = $this->baseUrl . $path . $this->buildQueryString($query);

        $headers = array_merge(
            $this->defaultHeaders,
            [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json',
                'User-Agent' => sprintf('scaluto-php/%s PHP/%s', self::SDK_VERSION, PHP_VERSION),
            ],
            $extraHeaders,
            $opts->headers,
        );
        if ($opts->idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $opts->idempotencyKey;
        }

        $lastConnectionException = null;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = $this->sendWithRedirects($method, $url, $headers, $body, $timeoutMs);
            } catch (ConnectionException $exception) {
                $lastConnectionException = $exception;
                if ($attempt < $maxRetries && $this->isSafeToRetry($method, $opts->idempotencyKey)) {
                    ($this->sleeper)($this->backoffDelayMs($attempt, null));
                    continue;
                }
                throw $exception;
            }

            if ($response->isSuccess()) {
                return $response;
            }

            $canRetry = $attempt < $maxRetries
                && $this->isSafeToRetry($method, $opts->idempotencyKey)
                && \in_array($response->status, self::RETRYABLE_STATUSES, true);
            if ($canRetry) {
                ($this->sleeper)($this->backoffDelayMs($attempt, $response->header('retry-after')));
                continue;
            }

            throw ExceptionFactory::fromResponse($response->status, $this->safeDecodeError($response->body), $response->headers);
        }

        throw $lastConnectionException ?? new ConnectionException('Request failed for an unknown reason');
    }

    /**
     * Follows a chain of 3xx responses itself, one hop at a time, instead of
     * letting curl do it — the only way to guarantee the `Authorization`
     * header is dropped the moment a redirect crosses to a different origin
     * (scheme + host + port). A plain `CURLOPT_FOLLOWLOCATION => true` does
     * not give that guarantee: curl only strips its *own* managed
     * Basic/Digest/NTLM auth on a cross-host redirect
     * (`CURLOPT_UNRESTRICTED_AUTH`), not a bearer token set by hand via
     * `CURLOPT_HTTPHEADER`, which it happily resends to any `Location`.
     */
    private function sendWithRedirects(string $method, string $url, array $headers, array|string|null $body, int $timeoutMs): HttpResponse
    {
        $currentUrl = $url;
        $currentMethod = $method;
        $currentHeaders = $headers;
        $currentBody = $body;

        for ($redirects = 0;; $redirects++) {
            $response = $this->transport->send($currentMethod, $currentUrl, $currentHeaders, $currentBody, $timeoutMs);

            if (!\in_array($response->status, [301, 302, 303, 307, 308], true)) {
                return $response;
            }

            $location = $response->header('location');
            if ($location === null || $redirects >= self::MAX_REDIRECTS) {
                return $response;
            }

            $nextUrl = $this->resolveUrl($currentUrl, $location);

            if ($this->origin($nextUrl) !== $this->origin($currentUrl)) {
                unset($currentHeaders['Authorization']);
            }

            if (\in_array($response->status, [301, 302, 303], true) && !\in_array($currentMethod, ['GET', 'HEAD'], true)) {
                // Matches curl's and every browser's long-standing default:
                // a 301/302/303 after a non-GET downgrades to a bodiless GET.
                // 307/308 are the spec-correct way to redirect-with-method, so
                // those preserve the method and body untouched.
                $currentMethod = 'GET';
                $currentBody = null;
            }

            $currentUrl = $nextUrl;
        }
    }

    private function resolveUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';
        $port = isset($base['port']) ? ':' . $base['port'] : '';

        if (str_starts_with($location, '/')) {
            return sprintf('%s://%s%s%s', $scheme, $host, $port, $location);
        }

        $basePath = $base['path'] ?? '/';
        $directory = substr($basePath, 0, (int) strrpos($basePath, '/') + 1);

        return sprintf('%s://%s%s%s%s', $scheme, $host, $port, $directory, $location);
    }

    private function origin(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return $scheme . '://' . $host . ':' . $port;
    }

    /** @param array<string, mixed>|null $query */
    private function buildQueryString(?array $query): string
    {
        if ($query === null || $query === []) {
            return '';
        }

        $pairs = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (\is_array($value)) {
                foreach ($value as $item) {
                    $pairs[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $item);
                }
                continue;
            }
            if (\is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $pairs[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }

        return $pairs === [] ? '' : '?' . implode('&', $pairs);
    }

    /** Methods it is safe to retry automatically: they never duplicate work. */
    private function isSafeToRetry(string $method, ?string $idempotencyKey): bool
    {
        if ($method === 'GET') {
            return true;
        }

        return $idempotencyKey !== null;
    }

    private function backoffDelayMs(int $attempt, ?string $retryAfterHeader): int
    {
        if ($retryAfterHeader !== null && is_numeric($retryAfterHeader)) {
            return (int) ((float) $retryAfterHeader * 1000);
        }

        $base = min(500 * 2 ** $attempt, 8_000);
        $jitter = (int) (mt_rand(0, (int) ($base * 0.2 * 1000)) / 1000);

        return $base + $jitter;
    }

    /** @return array<string, mixed>|null */
    private function safeDecodeError(string $body): ?array
    {
        if ($body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (!\is_array($decoded)) {
            return null;
        }
        $error = $decoded['error'] ?? null;

        return \is_array($error) ? $error : null;
    }
}
