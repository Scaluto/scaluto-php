<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Project;
use Scaluto\Generated\ProjectAnalytics;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Projects` tag: `/v1/projects` (docs/api.md#projects-and-folders) — read-only on `/v1`. */
final class Projects extends AbstractResource
{
    /** Retrieves a project. */
    public function retrieve(string $id, array|RequestOptions $options = []): Project
    {
        $result = $this->http->request('GET', '/projects/' . rawurlencode($id), options: $options);

        return Project::fromArray($result['data']);
    }

    /**
     * Lists projects.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<Project>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/projects', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Project::fromArray(...), $params);
    }

    /**
     * Summarizes a project's rendered work over a window.
     *
     * @param array{days?: int} $params Default 30, max 365.
     */
    public function analytics(string $id, array $params = [], array|RequestOptions $options = []): ProjectAnalytics
    {
        $result = $this->http->request('GET', '/projects/' . rawurlencode($id) . '/analytics', query: $params, options: $options);

        return ProjectAnalytics::fromArray($result['data']);
    }
}
