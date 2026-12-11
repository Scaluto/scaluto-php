<?php

declare(strict_types=1);

namespace Scaluto\Generated\Enum;

/** Generated from openapi/openapi.json by scripts/generate-types.php. Do not hand-edit. */
enum BulkJobStatus: string
{
    case AwaitingApproval = 'awaiting_approval';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Running = 'running';
    case Stopped = 'stopped';
    case Complete = 'complete';
}
