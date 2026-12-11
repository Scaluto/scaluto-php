<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class ProjectAnalytics
{
    public function __construct(
        public readonly Project $project,
        public readonly string $since,
        public readonly string $until,
        public readonly int $days,
        public readonly array $window,
        public readonly array $allTime,
        public readonly int $previousWindowImages,
        public readonly array $daily,
        public readonly array $formats,
        public readonly array $sources,
        public readonly array $templates,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            project: Project::fromArray($data['project'] ?? []),
            since: $data['since'] ?? null,
            until: $data['until'] ?? null,
            days: $data['days'] ?? null,
            window: $data['window'] ?? null,
            allTime: $data['all_time'] ?? null,
            previousWindowImages: $data['previous_window_images'] ?? null,
            daily: $data['daily'] ?? null,
            formats: $data['formats'] ?? null,
            sources: $data['sources'] ?? null,
            templates: $data['templates'] ?? null,
        );
    }
}
