<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * The stable `error.code` values documented in docs/api.md#errors.
 *
 * New codes may be added within `/v1` (the compatibility promise only ever
 * adds). Always branch on the HTTP status / exception class first and treat
 * this enum as a convenience for the codes known at the time this SDK was
 * published — use {@see ApiException::getScalutoCode()} to get the raw
 * string even when it doesn't match any case here.
 */
enum ErrorCode: string
{
    case InvalidRequest = 'invalid_request';
    case Unauthorized = 'unauthorized';
    case InsufficientCredits = 'insufficient_credits';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case Conflict = 'conflict';
    case PayloadTooLarge = 'payload_too_large';
    case RateLimited = 'rate_limited';
    case InternalError = 'internal_error';
    case RenderFailed = 'render_failed';
}
