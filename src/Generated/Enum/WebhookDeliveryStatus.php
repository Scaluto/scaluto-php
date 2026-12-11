<?php

declare(strict_types=1);

namespace Scaluto\Generated\Enum;

/** Generated from openapi/openapi.json by scripts/generate-types.php. Do not hand-edit. */
enum WebhookDeliveryStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
