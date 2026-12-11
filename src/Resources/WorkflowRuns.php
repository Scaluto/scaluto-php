<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\WorkflowRun;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\Polling\Poller;
use Scaluto\RequestOptions;

/** `POST/GET /v1/workflows/{id}/runs`, exposed as `$client->workflows->runs`. */
final class WorkflowRuns extends AbstractResource
{
    /**
     * Runs a workflow now, outside its normal trigger. `409` if the
     * workflow is paused.
     *
     * @param array{data?: array<string, string>} $params String values merged into the render as variables.
     */
    public function trigger(string $workflowId, array $params = [], array|RequestOptions $options = []): WorkflowRun
    {
        $result = $this->http->request('POST', '/workflows/' . rawurlencode($workflowId) . '/runs', jsonBody: $params, options: $options);

        return WorkflowRun::fromArray($result['data']);
    }

    /**
     * Like {@see trigger()}, but polls until the run reaches a terminal status.
     *
     * @param array{interval_ms?: int, timeout_ms?: int} $pollOptions
     */
    public function triggerAndPoll(string $workflowId, array $params = [], array|RequestOptions $options = [], array $pollOptions = []): WorkflowRun
    {
        $run = $this->trigger($workflowId, $params, $options);
        if ($run->isTerminal()) {
            return $run;
        }

        return $this->poll($workflowId, $run->id, $options, $pollOptions);
    }

    /** Retrieves a workflow run. */
    public function retrieve(string $workflowId, string $runId, array|RequestOptions $options = []): WorkflowRun
    {
        $path = '/workflows/' . rawurlencode($workflowId) . '/runs/' . rawurlencode($runId);
        $result = $this->http->request('GET', $path, options: $options);

        return WorkflowRun::fromArray($result['data']);
    }

    /**
     * Polls a workflow run until it reaches `succeeded`, `partial`, `failed` or `skipped`.
     *
     * @param array{interval_ms?: int, timeout_ms?: int} $pollOptions
     */
    public function poll(string $workflowId, string $runId, array|RequestOptions $options = [], array $pollOptions = []): WorkflowRun
    {
        return Poller::poll(
            fn () => $this->retrieve($workflowId, $runId, $options),
            static fn (WorkflowRun $run) => $run->isTerminal(),
            $pollOptions,
        );
    }

    /**
     * Lists a workflow's runs.
     *
     * @param array{limit?: int, starting_after?: string, status?: string} $params
     * @return Page<WorkflowRun>
     */
    public function list(string $workflowId, array $params = [], array|RequestOptions $options = []): Page
    {
        $path = '/workflows/' . rawurlencode($workflowId) . '/runs';
        $fetch = fn (array $query): array => $this->http->request('GET', $path, query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, WorkflowRun::fromArray(...), $params);
    }
}
