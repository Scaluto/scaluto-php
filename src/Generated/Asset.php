<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Asset
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $url,
        public readonly string $contentType,
        public readonly int $sizeBytes,
        public readonly array $metadata,
        public readonly ?string $externalId,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            name: $data['name'] ?? null,
            url: $data['url'] ?? null,
            contentType: $data['content_type'] ?? null,
            sizeBytes: $data['size_bytes'] ?? null,
            metadata: $data['metadata'] ?? null,
            externalId: $data['external_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
        );
    }
}
