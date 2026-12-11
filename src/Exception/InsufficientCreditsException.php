<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** 402 `insufficient_credits` — the workspace's credit balance is empty. Nothing was charged. */
class InsufficientCreditsException extends ApiException
{
}
