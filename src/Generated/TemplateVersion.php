<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class TemplateVersion
{
    public function __construct(
        public readonly string $id,
        public readonly int $version,
        public readonly string $status,
        public readonly string $createdAt,
        public readonly ?string $publishedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            version: $data['version'] ?? null,
            status: $data['status'] ?? null,
            createdAt: $data['created_at'] ?? null,
            publishedAt: $data['published_at'] ?? null,
        );
    }
}
