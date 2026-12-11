<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Folder;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Folders` tag: `/v1/folders` (docs/api.md#projects-and-folders) — read-only on `/v1`. */
final class Folders extends AbstractResource
{
    /** Retrieves a folder. */
    public function retrieve(string $id, array|RequestOptions $options = []): Folder
    {
        $result = $this->http->request('GET', '/folders/' . rawurlencode($id), options: $options);

        return Folder::fromArray($result['data']);
    }

    /**
     * Lists folders.
     *
     * @param array{limit?: int, starting_after?: string, project_id?: string} $params `project_id` filters to one project's folders.
     * @return Page<Folder>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/folders', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Folder::fromArray(...), $params);
    }
}
