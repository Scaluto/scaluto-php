<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 429 `rate_limited` — slow down. {@see getRetryAfter()} says how long, from the `Retry-After` header. */
class RateLimitException extends ApiException
{
    public function __construct(
        string $message,
        ?int $status = null,
        ?string $scalutoCode = null,
        ?string $param = null,
        ?string $requestId = null,
        ?array $headers = null,
        ?\Throwable $previous = null,
        private readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $status, $scalutoCode, $param, $requestId, $headers, $previous);
    }

    /** Seconds to wait, when the server sent `Retry-After`. */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
