<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\BulkJob;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Bulk jobs` tag: `/v1/bulk-jobs` (docs/api.md#bulk-jobs) — a tracking object, not a one-call pipeline. */
final class BulkJobs extends AbstractResource
{
    /**
     * Starts a bulk render run from CSV text (1–500 data rows).
     *
     * @param array{file_name: string, csv: string, template_id?: string, format?: string, width?: int, height?: int, folder_id?: string} $params
     *   `csv` is the whole spreadsheet as CSV text (not a JSON rows array, and not a file upload).
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function create(array $params, array|RequestOptions $options = []): BulkJob
    {
        $result = $this->http->request('POST', '/bulk-jobs', jsonBody: $params, options: $options);

        return BulkJob::fromArray($result['data']);
    }

    /** Retrieves a bulk render run. */
    public function retrieve(string $id, array|RequestOptions $options = []): BulkJob
    {
        $result = $this->http->request('GET', '/bulk-jobs/' . rawurlencode($id), options: $options);

        return BulkJob::fromArray($result['data']);
    }

    /**
     * Updates a bulk run's status or failed count. `409` if the run is
     * still waiting for approval.
     *
     * @param array{failed_count?: int, status?: string} $params `status` is `"running"` or `"stopped"`.
     */
    public function update(string $id, array $params, array|RequestOptions $options = []): BulkJob
    {
        $result = $this->http->request('PATCH', '/bulk-jobs/' . rawurlencode($id), jsonBody: $params, options: $options);

        return BulkJob::fromArray($result['data']);
    }

    /** Deletes a bulk render run, its history entry, its ledger rows and its stored objects. */
    public function delete(string $id, array|RequestOptions $options = []): void
    {
        $this->http->request('DELETE', '/bulk-jobs/' . rawurlencode($id), options: $options);
    }

    /**
     * Lists bulk render runs.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<BulkJob>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/bulk-jobs', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, BulkJob::fromArray(...), $params);
    }

    /** Closes a bulk run. */
    public function complete(string $id, array|RequestOptions $options = []): BulkJob
    {
        $result = $this->http->request('POST', '/bulk-jobs/' . rawurlencode($id) . '/complete', options: $options);

        return BulkJob::fromArray($result['data']);
    }
}
