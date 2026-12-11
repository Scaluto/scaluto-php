<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * 500 `internal_error`, or 500/503/504 `render_failed` — something broke on
 * Scaluto's side, or a render/document itself failed or timed out (never
 * charged in either case).
 */
class ServerException extends ApiException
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

    /** Seconds to wait, when the server sent `Retry-After` (always present on a 503 `render_failed`). */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
