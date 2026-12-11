<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Folder
{
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $projectName,
        public readonly string $name,
        public readonly int $imageCount,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            projectId: $data['project_id'] ?? null,
            projectName: $data['project_name'] ?? null,
            name: $data['name'] ?? null,
            imageCount: $data['image_count'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }
}
