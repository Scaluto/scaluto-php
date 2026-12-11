<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/** The request (or a polling loop) was aborted because it exceeded its timeout. */
class TimeoutException extends ConnectionException
{
}
