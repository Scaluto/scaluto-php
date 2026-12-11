<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * Builds the right {@see ApiException} subclass for an HTTP response, per
 * the status/code table in docs/api.md#errors. An unrecognized `code` still
 * gets a correctly-typed exception for its HTTP status, per the API's
 * compatibility promise ("treat a code you do not know as the generic
 * failure its HTTP status describes") — the exact `code` string is always
 * preserved on the exception via {@see ApiException::getScalutoCode()}.
 */
final class ExceptionFactory
{
    /**
     * @param array<string, mixed>|null $errorBody The parsed `error` object from the response body, if any.
     * @param array<string, string> $headers Response headers, lower-cased keys.
     */
    public static function fromResponse(int $status, ?array $errorBody, array $headers): ApiException
    {
        $message = (is_string($errorBody['message'] ?? null) ? $errorBody['message'] : null)
            ?? sprintf('Request failed with status %d', $status);
        $code = is_string($errorBody['code'] ?? null) ? $errorBody['code'] : null;
        $param = is_string($errorBody['param'] ?? null) ? $errorBody['param'] : null;
        $requestId = is_string($errorBody['request_id'] ?? null) ? $errorBody['request_id'] : null;
        $retryAfterHeader = $headers['retry-after'] ?? null;
        $retryAfter = $retryAfterHeader !== null && is_numeric($retryAfterHeader) ? (int) $retryAfterHeader : null;

        return match (true) {
            $status === 400 => new InvalidRequestException($message, $status, $code, $param, $requestId, $headers),
            $status === 401 => new AuthenticationException($message, $status, $code, $param, $requestId, $headers),
            $status === 402 => new InsufficientCreditsException($message, $status, $code, $param, $requestId, $headers),
            $status === 403 => new PermissionException($message, $status, $code, $param, $requestId, $headers),
            $status === 404 => new NotFoundException($message, $status, $code, $param, $requestId, $headers),
            $status === 409 => new ConflictException($message, $status, $code, $param, $requestId, $headers),
            $status === 413 => new PayloadTooLargeException($message, $status, $code, $param, $requestId, $headers, null, $retryAfter),
            $status === 429 => new RateLimitException($message, $status, $code, $param, $requestId, $headers, null, $retryAfter),
            $status >= 500 => new ServerException($message, $status, $code, $param, $requestId, $headers, null, $retryAfter),
            default => new class ($message, $status, $code, $param, $requestId, $headers) extends ApiException {
            },
        };
    }
}
