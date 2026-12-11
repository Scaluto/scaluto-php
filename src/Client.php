<?php

declare(strict_types=1);

namespace Scaluto;

use Scaluto\Http\CurlTransport;
use Scaluto\Http\HttpClient;
use Scaluto\Http\TransportInterface;
use Scaluto\Resources\Account;
use Scaluto\Resources\Assets;
use Scaluto\Resources\BulkJobs;
use Scaluto\Resources\Connections;
use Scaluto\Resources\Documents;
use Scaluto\Resources\Events;
use Scaluto\Resources\Files;
use Scaluto\Resources\Folders;
use Scaluto\Resources\Fonts;
use Scaluto\Resources\Projects;
use Scaluto\Resources\Renders;
use Scaluto\Resources\Templates;
use Scaluto\Resources\Webhooks;
use Scaluto\Resources\Workflows;

/**
 * The Scaluto API client. One instance per API key; safe to share and reuse
 * across requests (it holds no per-request state).
 *
 * ```php
 * $client = new Scaluto\Client(apiKey: getenv('SCALUTO_API_KEY'));
 * $render = $client->renders->create(['template_id' => 12]);
 * echo $render->url;
 * ```
 */
final class Client
{
    public readonly Account $account;
    public readonly Renders $renders;
    public readonly Documents $documents;
    public readonly Templates $templates;
    public readonly Assets $assets;
    public readonly Workflows $workflows;
    public readonly BulkJobs $bulkJobs;
    public readonly Connections $connections;
    public readonly Projects $projects;
    public readonly Folders $folders;
    public readonly Fonts $fonts;
    public readonly Events $events;
    public readonly Webhooks $webhooks;
    public readonly Files $files;

    private readonly HttpClient $http;

    public const DEFAULT_BASE_URL = 'https://api.scaluto.com/v1';
    public const DEFAULT_TIMEOUT_MS = 60_000;
    public const DEFAULT_MAX_RETRIES = 2;

    /**
     * @param ?string $apiKey Your `scl_live_…`/`scl_test_…` API key. Defaults
     *   to the `SCALUTO_API_KEY` environment variable. Create keys under
     *   **API keys** in the Scaluto app; a key belongs to one workspace.
     * @param string $baseUrl Defaults to `https://api.scaluto.com/v1`. Point
     *   this at your `API_BASE_URL` if you self-host.
     * @param int $timeoutMs Request timeout in milliseconds. A sync render
     *   can itself wait up to 30s server-side.
     * @param int $maxRetries How many times to automatically retry a
     *   request. Only ever applied to `GET`s, or to a write sent with an
     *   `Idempotency-Key` — retrying any other write automatically would
     *   risk duplicating it.
     * @param array<string, string> $defaultHeaders Extra headers sent on every request.
     * @param ?TransportInterface $transport Overrides the HTTP transport
     *   (mainly for testing) — defaults to a `curl`-based implementation.
     * @param ?\Closure $sleeper Overrides the delay-between-retries function
     *   (mainly for testing, so a retry test doesn't spend real wall-clock
     *   time) — defaults to a real `usleep`.
     */
    public function __construct(
        ?string $apiKey = null,
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeoutMs = self::DEFAULT_TIMEOUT_MS,
        int $maxRetries = self::DEFAULT_MAX_RETRIES,
        array $defaultHeaders = [],
        ?TransportInterface $transport = null,
        ?\Closure $sleeper = null,
    ) {
        $resolvedKey = $apiKey ?? (getenv('SCALUTO_API_KEY') ?: null);
        if ($resolvedKey === null || $resolvedKey === '') {
            throw new \InvalidArgumentException(
                'Missing API key. Pass apiKey to `new Scaluto\\Client(...)`, or set the SCALUTO_API_KEY ' .
                'environment variable. Create a key under API keys in the Scaluto app.',
            );
        }

        $this->http = new HttpClient(
            apiKey: $resolvedKey,
            baseUrl: rtrim($baseUrl, '/'),
            timeoutMs: $timeoutMs,
            maxRetries: $maxRetries,
            defaultHeaders: $defaultHeaders,
            transport: $transport ?? new CurlTransport(),
            sleeper: $sleeper,
        );

        $this->account = new Account($this->http);
        $this->renders = new Renders($this->http);
        $this->documents = new Documents($this->http);
        $this->templates = new Templates($this->http);
        $this->assets = new Assets($this->http);
        $this->workflows = new Workflows($this->http);
        $this->bulkJobs = new BulkJobs($this->http);
        $this->connections = new Connections($this->http);
        $this->projects = new Projects($this->http);
        $this->folders = new Folders($this->http);
        $this->fonts = new Fonts($this->http);
        $this->events = new Events($this->http);
        $this->webhooks = new Webhooks($this->http);
        $this->files = new Files($this->http);
    }
}
