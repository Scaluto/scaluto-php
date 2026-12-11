<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Workflow;
use Scaluto\Generated\WorkflowDetail;
use Scaluto\Http\HttpClient;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Workflows` tag: `/v1/workflows` (docs/api.md#workflows) — one webhook destination, no spreadsheet source. */
final class Workflows extends AbstractResource
{
    public readonly WorkflowRuns $runs;

    public function __construct(HttpClient $http)
    {
        parent::__construct($http);
        $this->runs = new WorkflowRuns($http);
    }

    /**
     * Creates a workflow.
     *
     * @param array{name?: string, template_id?: string, format?: string, width?: int, height?: int, variables?: array<string, mixed>, trigger?: string, schedule?: array<string, mixed>, timezone?: string, destination_webhook_url?: string, destination_headers?: array<string, string>, destination_secret?: string, enabled?: bool, hold_for_approval?: bool, rotate_trigger_token?: bool} $params
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function create(array $params, array|RequestOptions $options = []): Workflow
    {
        $result = $this->http->request('POST', '/workflows', jsonBody: $params, options: $options);

        return Workflow::fromArray($result['data']);
    }

    /** Retrieves a workflow, with its inputs. */
    public function retrieve(string $id, array|RequestOptions $options = []): WorkflowDetail
    {
        $result = $this->http->request('GET', '/workflows/' . rawurlencode($id), options: $options);

        return WorkflowDetail::fromArray($result['data']);
    }

    /**
     * Partially updates a workflow — only the fields sent are changed.
     *
     * @param array<string, mixed> $params Same shape as {@see create()}'s `$params`.
     */
    public function update(string $id, array $params, array|RequestOptions $options = []): Workflow
    {
        $result = $this->http->request('PATCH', '/workflows/' . rawurlencode($id), jsonBody: $params, options: $options);

        return Workflow::fromArray($result['data']);
    }

    /** Deletes a workflow. */
    public function delete(string $id, array|RequestOptions $options = []): void
    {
        $this->http->request('DELETE', '/workflows/' . rawurlencode($id), options: $options);
    }

    /**
     * Lists workflows.
     *
     * @param array{limit?: int, starting_after?: string, template_id?: string, enabled?: bool} $params
     * @return Page<Workflow>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/workflows', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Workflow::fromArray(...), $params);
    }

    /** Pauses a workflow. */
    public function pause(string $id, array|RequestOptions $options = []): Workflow
    {
        $result = $this->http->request('POST', '/workflows/' . rawurlencode($id) . '/pause', options: $options);

        return Workflow::fromArray($result['data']);
    }

    /** Resumes a paused workflow. */
    public function resume(string $id, array|RequestOptions $options = []): Workflow
    {
        $result = $this->http->request('POST', '/workflows/' . rawurlencode($id) . '/resume', options: $options);

        return Workflow::fromArray($result['data']);
    }
}
