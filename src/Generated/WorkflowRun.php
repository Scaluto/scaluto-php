<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class WorkflowRun
{
    public function __construct(
        public readonly string $id,
        public readonly string $workflowId,
        public readonly string $status,
        public readonly string $firedBy,
        public readonly ?string $renderId,
        public readonly string $createdAt,
        public readonly ?string $completedAt,
        public readonly ?string $error,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            workflowId: $data['workflow_id'] ?? null,
            status: $data['status'] ?? null,
            firedBy: $data['fired_by'] ?? null,
            renderId: $data['render_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
            completedAt: $data['completed_at'] ?? null,
            error: $data['error'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\WorkflowRunStatus
    {
        return Enum\WorkflowRunStatus::tryFrom($this->status ?? '');
    }

    public function firedByEnum(): ?Enum\WorkflowRunFiredBy
    {
        return Enum\WorkflowRunFiredBy::tryFrom($this->firedBy ?? '');
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, ['succeeded', 'partial', 'failed', 'skipped'], true);
    }
}
