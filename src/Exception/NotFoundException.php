<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 404 `not_found` — the resource doesn't exist in your workspace, or a `template_id` was sent in the wrong form for this endpoint. */
class NotFoundException extends ApiException
{
}
