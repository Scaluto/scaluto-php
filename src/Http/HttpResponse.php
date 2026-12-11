<?php

declare(strict_types=1);

namespace Scaluto\Http;

/** A raw HTTP response: status, lower-cased headers, and the unparsed body. */
final class HttpResponse
{
    /**
     * @param array<string, string> $headers Lower-cased header name => value
     *   (when a header repeats, values are joined with ", " as curl itself
     *   returns them).
     */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
    ) {
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function isSuccess(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
