<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class TemplateDetail extends Template
{
    public function __construct(
        string $id,
        string $name,
        int $width,
        int $height,
        ?string $thumbnailUrl,
        array $metadata,
        ?string $externalId,
        string $createdAt,
        string $updatedAt,
        public readonly array $elements,
        public readonly bool $elementsKnown,
        public readonly array $pages,
    ) {
        parent::__construct($id, $name, $width, $height, $thumbnailUrl, $metadata, $externalId, $createdAt, $updatedAt);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        return new static(
            id: $data['id'] ?? null,
            name: $data['name'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            thumbnailUrl: $data['thumbnail_url'] ?? null,
            metadata: $data['metadata'] ?? null,
            externalId: $data['external_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
            elements: array_map(Element::fromArray(...), $data['elements'] ?? []),
            elementsKnown: $data['elements_known'] ?? null,
            pages: array_map(TemplatePage::fromArray(...), $data['pages'] ?? []),
        );
    }
}
