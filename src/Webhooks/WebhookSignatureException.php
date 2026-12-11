<?php

declare(strict_types=1);

namespace Scaluto\Webhooks;

use Scaluto\Exception\ScalutoException;

/**
 * Thrown by {@see Signature::verifyRenderWebhook()} and
 * {@see Signature::verifyEndpointDelivery()} when a signature header is
 * missing, malformed, outside the timestamp tolerance, or does not match any
 * given secret.
 */
class WebhookSignatureException extends ScalutoException
{
}
