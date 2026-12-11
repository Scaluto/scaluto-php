<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class BulkJob
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $templateId,
        public readonly string $templateName,
        public readonly string $fileName,
        public readonly string $format,
        public readonly int $width,
        public readonly int $height,
        public readonly int $totalRecords,
        public readonly int $renderedCount,
        public readonly int $failedCount,
        public readonly string $status,
        public readonly ?string $folderId,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            templateId: $data['template_id'] ?? null,
            templateName: $data['template_name'] ?? null,
            fileName: $data['file_name'] ?? null,
            format: $data['format'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            totalRecords: $data['total_records'] ?? null,
            renderedCount: $data['rendered_count'] ?? null,
            failedCount: $data['failed_count'] ?? null,
            status: $data['status'] ?? null,
            folderId: $data['folder_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\BulkJobStatus
    {
        return Enum\BulkJobStatus::tryFrom($this->status ?? '');
    }
}
