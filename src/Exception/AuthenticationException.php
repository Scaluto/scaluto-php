<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 401 `unauthorized` — the key is missing, wrong, or revoked. */
class AuthenticationException extends ApiException
{
}
