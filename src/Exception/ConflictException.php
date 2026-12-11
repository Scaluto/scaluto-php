<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * 409 `conflict` — a duplicate `external_id`, an `Idempotency-Key` reused
 * with a different body, a template with no approved version, a bulk job
 * awaiting approval, or `webhook_limit` (endpoint cap reached).
 */
class ConflictException extends ApiException
{
}
