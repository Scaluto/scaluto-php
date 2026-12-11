<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\TemplateVersion;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `GET /v1/templates/{id}/versions`, exposed as `$client->templates->versions`. */
final class TemplateVersions extends AbstractResource
{
    /**
     * Lists a template's versions, newest first.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<TemplateVersion>
     */
    public function list(string $templateId, array $params = [], array|RequestOptions $options = []): Page
    {
        $path = '/templates/' . rawurlencode($templateId) . '/versions';
        $fetch = fn (array $query): array => $this->http->request('GET', $path, query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, TemplateVersion::fromArray(...), $params);
    }
}
