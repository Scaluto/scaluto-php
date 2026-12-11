<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class AuditEvent
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $apiKeyId,
        public readonly string $action,
        public readonly string $targetType,
        public readonly string $targetId,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            actorId: $data['actor_id'] ?? null,
            apiKeyId: $data['api_key_id'] ?? null,
            action: $data['action'] ?? null,
            targetType: $data['target_type'] ?? null,
            targetId: $data['target_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
        );
    }
}
