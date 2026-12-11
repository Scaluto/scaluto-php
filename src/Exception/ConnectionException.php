<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * A network failure — the request never got an HTTP response at all (DNS
 * failure, connection refused, TLS error, connection reset, …). Never carries
 * an HTTP status or Scaluto error code, unlike {@see ApiException}.
 */
class ConnectionException extends ScalutoException
{
}
