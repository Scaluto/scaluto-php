<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * Base class for an error that reached the API and came back as a
 * documented non-2xx response (see docs/api.md#errors). Carries the parsed
 * error envelope: `status`, Scaluto's own `code`, the offending `param` (when
 * there is one) and `request_id` (handy when contacting support).
 *
 * A network failure or timeout never reaches this class — see
 * {@see ConnectionException} / {@see TimeoutException} instead.
 */
abstract class ApiException extends ScalutoException
{
    public function __construct(
        string $message,
        private readonly ?int $status = null,
        private readonly ?string $scalutoCode = null,
        private readonly ?string $param = null,
        private readonly ?string $requestId = null,
        /** @var array<string, string>|null */
        private readonly ?array $headers = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    /** Scaluto's stable error code (e.g. `"not_found"`), per docs/api.md#errors. Raw string, even if unrecognized. */
    public function getScalutoCode(): ?string
    {
        return $this->scalutoCode;
    }

    /** The request field at fault, e.g. `"modifications.title.font_size"` or `"output.format"`. */
    public function getParam(): ?string
    {
        return $this->param;
    }

    /** Scaluto's request id, useful when contacting support. */
    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    /** @return array<string, string>|null Response headers, with Authorization-adjacent values never present (the request never echoes them back). */
    public function getHeaders(): ?array
    {
        return $this->headers;
    }

    /** The matching {@see ErrorCode} case, or null when the server sent a code this SDK version doesn't know about yet. */
    public function getErrorCode(): ?ErrorCode
    {
        return $this->scalutoCode !== null ? ErrorCode::tryFrom($this->scalutoCode) : null;
    }
}
