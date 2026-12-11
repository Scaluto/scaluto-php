<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Template;
use Scaluto\Generated\TemplateDetail;
use Scaluto\Generated\TemplateDraft;
use Scaluto\Http\HttpClient;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Templates` tag: `/v1/templates`, `/v1/templates/import`, `/v1/templates/generate` (docs/api.md#templates). */
final class Templates extends AbstractResource
{
    public readonly TemplateVersions $versions;

    public function __construct(HttpClient $http)
    {
        parent::__construct($http);
        $this->versions = new TemplateVersions($http);
    }

    /**
     * Creates a template. `pages`, when non-empty, replaces
     * `html_structure`/`schema` as the page source for a multi-page document.
     *
     * @param array{name: string, html_structure?: string, schema?: array<string, mixed>, pages?: list<array<string, mixed>>, default_variables?: array<string, mixed>, global_variables?: array<string, mixed>, metadata?: array<string, string>, external_id?: string} $params
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function create(array $params, array|RequestOptions $options = []): Template
    {
        $result = $this->http->request('POST', '/templates', jsonBody: $params, options: $options);

        return Template::fromArray($result['data']);
    }

    /** Retrieves a template, with its elements (page 0 only) and its full page list. */
    public function retrieve(string $id, array|RequestOptions $options = []): TemplateDetail
    {
        $result = $this->http->request('GET', '/templates/' . rawurlencode($id), options: $options);

        return TemplateDetail::fromArray($result['data']);
    }

    /**
     * Updates a template. Omitted fields are left unchanged.
     *
     * @param array{name?: string, html_structure?: string, schema?: array<string, mixed>, pages?: list<array<string, mixed>>, default_variables?: array<string, mixed>, global_variables?: ?array<string, mixed>, tags?: list<string>, metadata?: array<string, string>, external_id?: ?string} $params
     */
    public function update(string $id, array $params, array|RequestOptions $options = []): Template
    {
        $result = $this->http->request('PATCH', '/templates/' . rawurlencode($id), jsonBody: $params, options: $options);

        return Template::fromArray($result['data']);
    }

    /** Deletes a template. `409` if it's in use somewhere that blocks deletion (e.g. an enabled workflow). */
    public function delete(string $id, array|RequestOptions $options = []): void
    {
        $this->http->request('DELETE', '/templates/' . rawurlencode($id), options: $options);
    }

    /**
     * Lists templates.
     *
     * @param array{limit?: int, starting_after?: string, q?: string, external_id?: string} $params
     * @return Page<Template>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/templates', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Template::fromArray(...), $params);
    }

    /**
     * Saves a pasted HTML document as a new template — the simplest way to
     * create one from code: send raw HTML and Scaluto figures out the
     * editable elements.
     *
     * @param array{name: string, html_structure: string, width?: int, height?: int, metadata?: array<string, string>, external_id?: string} $params
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function import(array $params, array|RequestOptions $options = []): Template
    {
        $result = $this->http->request('POST', '/templates/import', jsonBody: $params, options: $options);

        return Template::fromArray($result['data']);
    }

    /**
     * Turns a written brief into an unsaved design document. Costs credits;
     * the result has no `id` — save it with {@see create()} to keep it.
     *
     * @param array{description: string, width?: int, height?: int} $params
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function generate(array $params, array|RequestOptions $options = []): TemplateDraft
    {
        $result = $this->http->request('POST', '/templates/generate', jsonBody: $params, options: $options);

        return TemplateDraft::fromArray($result['data']);
    }
}
