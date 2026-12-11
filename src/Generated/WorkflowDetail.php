<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class WorkflowDetail extends Workflow
{
    public function __construct(
        string $id,
        string $name,
        string $templateId,
        string $templateName,
        string $format,
        int $width,
        int $height,
        string $trigger,
        bool $enabled,
        string $createdAt,
        public readonly array $inputs,
    ) {
        parent::__construct($id, $name, $templateId, $templateName, $format, $width, $height, $trigger, $enabled, $createdAt);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        return new static(
            id: $data['id'] ?? null,
            name: $data['name'] ?? null,
            templateId: $data['template_id'] ?? null,
            templateName: $data['template_name'] ?? null,
            format: $data['format'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            trigger: $data['trigger'] ?? null,
            enabled: $data['enabled'] ?? null,
            createdAt: $data['created_at'] ?? null,
            inputs: $data['inputs'] ?? null,
        );
    }
}
