<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Event
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $createdAt,
        public readonly string $workspaceId,
        public readonly array $data,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            type: $data['type'] ?? null,
            createdAt: $data['created_at'] ?? null,
            workspaceId: $data['workspace_id'] ?? null,
            data: $data['data'] ?? null,
        );
    }

    /** @return array<string, mixed>|null */
    public function object(): ?array
    {
        return $this->data['object'] ?? null;
    }
}
