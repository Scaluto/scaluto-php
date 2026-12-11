<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
class Template
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $width,
        public readonly int $height,
        public readonly ?string $thumbnailUrl,
        public readonly array $metadata,
        public readonly ?string $externalId,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            name: $data['name'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            thumbnailUrl: $data['thumbnail_url'] ?? null,
            metadata: $data['metadata'] ?? null,
            externalId: $data['external_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }
}
