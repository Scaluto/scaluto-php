<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Review before committing — see the note at the top of that script.
 */
final class PageInput
{
    public function __construct(
        public readonly string $name,
        public readonly int $width,
        public readonly int $height,
        public readonly array $schema,
        public readonly string $htmlStructure,
        public readonly bool $visible,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            schema: $data['schema'] ?? null,
            htmlStructure: $data['html_structure'] ?? null,
            visible: $data['visible'] ?? null,
        );
    }
}
