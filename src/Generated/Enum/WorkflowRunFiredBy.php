<?php

declare(strict_types=1);

namespace Scaluto\Generated\Enum;

/** Generated from openapi/openapi.json by scripts/generate-types.php. Do not hand-edit. */
enum WorkflowRunFiredBy: string
{
    case Schedule = 'schedule';
    case Manual = 'manual';
    case Webhook = 'webhook';
    case Api = 'api';
    case Test = 'test';
}
