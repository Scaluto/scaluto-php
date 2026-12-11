<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class TemplatePage
{
    public function __construct(
        public readonly string $id,
        public readonly int $position,
        public readonly ?string $name,
        public readonly int $width,
        public readonly int $height,
        public readonly bool $visible,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            position: $data['position'] ?? null,
            name: $data['name'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            visible: $data['visible'] ?? null,
        );
    }
}
