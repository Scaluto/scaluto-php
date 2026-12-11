<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Render;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\Polling\Poller;
use Scaluto\RequestOptions;

/** `Renders` tag: `POST/GET /v1/renders`, `GET /v1/renders/{id}` (docs/api.md#renders). */
final class Renders extends AbstractResource
{
    /**
     * Renders a template. Synchronous by default for stills/PDFs (waits up
     * to 30s and returns the finished render); a `gif`, or setting
     * `output.mode: "async"` / `output.webhook_url`, returns immediately
     * with `status: "processing"` — poll {@see retrieve()} or use
     * {@see createAndPoll()}.
     *
     * @param array{template_id: string|int, modifications?: array<string, mixed>, output?: array{format?: string, mode?: string, webhook_url?: ?string}, metadata?: array<string, string>, external_id?: string, force_regenerate?: bool} $params
     *   `template_id` is the template's number (e.g. `12`, shown in the
     *   editor's API tab) or its raw UUID — *not* the `tpl_...` id.
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function create(array $params, array|RequestOptions $options = []): Render
    {
        $result = $this->http->request('POST', '/renders', jsonBody: $params, options: $options);

        return Render::fromArray($result['data']);
    }

    /**
     * Like {@see create()}, but if the render comes back still
     * `processing` (either because it was asynchronous, or a sync request's
     * 30s wait ran out), keeps polling {@see retrieve()} until it reaches
     * `completed` or `failed`.
     *
     * @param array{interval_ms?: int, timeout_ms?: int} $pollOptions
     */
    public function createAndPoll(array $params, array|RequestOptions $options = [], array $pollOptions = []): Render
    {
        $render = $this->create($params, $options);
        if ($render->isTerminal()) {
            return $render;
        }

        return $this->poll($render->id, $options, $pollOptions);
    }

    /** Retrieves a render. Records are kept for 90 days. */
    public function retrieve(string $id, array|RequestOptions $options = []): Render
    {
        $result = $this->http->request('GET', '/renders/' . rawurlencode($id), options: $options);

        return Render::fromArray($result['data']);
    }

    /**
     * Polls a render until it reaches `completed` or `failed`.
     *
     * @param array{interval_ms?: int, timeout_ms?: int} $pollOptions
     */
    public function poll(string $id, array|RequestOptions $options = [], array $pollOptions = []): Render
    {
        return Poller::poll(
            fn () => $this->retrieve($id, $options),
            static fn (Render $render) => $render->isTerminal(),
            $pollOptions,
        );
    }

    /**
     * Lists renders, newest first.
     *
     * @param array{limit?: int, starting_after?: string, external_id?: string, status?: string, template_id?: string, created_after?: string} $params
     * @return Page<Render>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/renders', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Render::fromArray(...), $params);
    }
}
