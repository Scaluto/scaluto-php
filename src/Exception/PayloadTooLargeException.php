<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 413 `payload_too_large` — the request body, an upload, or a value in it is over a documented limit. */
class PayloadTooLargeException extends ApiException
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
