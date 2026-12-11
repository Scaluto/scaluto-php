<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Document;
use Scaluto\Polling\Poller;
use Scaluto\RequestOptions;

/** `Documents` tag: `POST /v1/documents`, `GET /v1/documents/{id}`, `POST /v1/documents/{id}/retry`. */
final class Documents extends AbstractResource
{
    /**
     * Renders a multi-page template as an async document job. Always
     * asynchronous — poll {@see retrieve()} or use {@see createAndPoll()}.
     *
     * `output.modes` picks the format(s) ("images", "pdf", or both)
     * independently of how many pages the job renders: a page is rendered
     * once no matter how many modes ask for it, and `credits_used` counts
     * pages rendered, never pages times modes.
     *
     * @param array{template_id: string|int, pages?: list<string>, variables?: array{global?: array<string, mixed>, pages?: array<string, array<string, mixed>>}, output: array{modes: list<string>}, webhook_url?: string, metadata?: array<string, string>, external_id?: string} $params
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function create(array $params, array|RequestOptions $options = []): Document
    {
        $result = $this->http->request('POST', '/documents', jsonBody: $params, options: $options);

        return Document::fromArray($result['data']);
    }

    /**
     * Like {@see create()}, but polls until the job reaches a terminal status.
     *
     * @param array{interval_ms?: int, timeout_ms?: int} $pollOptions
     */
    public function createAndPoll(array $params, array|RequestOptions $options = [], array $pollOptions = []): Document
    {
        $document = $this->create($params, $options);
        if ($document->isTerminal()) {
            return $document;
        }

        return $this->poll($document->id, $options, $pollOptions);
    }

    /** Polls a document job. */
    public function retrieve(string $id, array|RequestOptions $options = []): Document
    {
        $result = $this->http->request('GET', '/documents/' . rawurlencode($id), options: $options);

        return Document::fromArray($result['data']);
    }

    /**
     * Polls a document job until it reaches `succeeded`, `partial` or `failed`.
     *
     * @param array{interval_ms?: int, timeout_ms?: int} $pollOptions
     */
    public function poll(string $id, array|RequestOptions $options = [], array $pollOptions = []): Document
    {
        return Poller::poll(
            fn () => $this->retrieve($id, $options),
            static fn (Document $document) => $document->isTerminal(),
            $pollOptions,
        );
    }

    /**
     * Re-queues only the pages still in a failed state; pages that already
     * succeeded are left exactly as they are. `409` if there are none to retry.
     */
    public function retry(string $id, array|RequestOptions $options = []): Document
    {
        $result = $this->http->request('POST', '/documents/' . rawurlencode($id) . '/retry', options: $options);

        return Document::fromArray($result['data']);
    }
}
