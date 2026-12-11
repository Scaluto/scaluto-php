<?php

declare(strict_types=1);

namespace Scaluto\Generated\Enum;

/** Generated from openapi/openapi.json by scripts/generate-types.php. Do not hand-edit. */
enum WorkflowRunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Delivering = 'delivering';
    case Succeeded = 'succeeded';
    case Partial = 'partial';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
