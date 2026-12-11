<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 400 `invalid_request` — bad JSON, an unknown top-level field, a missing required field, an unsupported value, a malformed modification, a bad `webhook_url`. */
class InvalidRequestException extends ApiException
{
}
