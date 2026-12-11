<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Element
{
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly string $label,
        public readonly ?string $default,
        public readonly array $properties,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            type: $data['type'] ?? null,
            label: $data['label'] ?? null,
            default: $data['default'] ?? null,
            properties: $data['properties'] ?? null,
        );
    }

    public function typeEnum(): ?Enum\ElementType
    {
        return Enum\ElementType::tryFrom($this->type ?? '');
    }
}
