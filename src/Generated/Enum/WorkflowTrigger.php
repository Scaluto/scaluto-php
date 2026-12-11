<?php

declare(strict_types=1);

namespace Scaluto\Generated\Enum;

/** Generated from openapi/openapi.json by scripts/generate-types.php. Do not hand-edit. */
enum WorkflowTrigger: string
{
    case Schedule = 'schedule';
    case Webhook = 'webhook';
    case Manual = 'manual';
}
