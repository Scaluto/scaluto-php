<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 403 `forbidden` — the key or role lacks the needed scope or permission. See docs/api.md#authentication-and-scopes. */
class PermissionException extends ApiException
{
}
