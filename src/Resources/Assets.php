<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Asset;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Assets` tag: `/v1/assets` (docs/api.md#assets) — images uploaded once and reused via `asset://<id>` in `modifications`. */
final class Assets extends AbstractResource
{
    /** The upload limit the API itself enforces (`413 payload_too_large` beyond this). */
    public const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;

    /**
     * Uploads an image asset as `multipart/form-data`. 10 MB limit.
     *
     * @param array{file: string|resource, filename?: string, content_type?: string, metadata?: array<string, string>, external_id?: string} $params
     *   `file` is either the raw binary content as a string, or an open
     *   stream resource (e.g. from `fopen()`) — it is read into memory in
     *   full either way, since the 10 MB cap makes that bounded and the API
     *   itself requires one `Content-Length`-known multipart body.
     * @param array{idempotency_key?: string, timeout_ms?: int, max_retries?: int}|RequestOptions $options
     */
    public function create(array $params, array|RequestOptions $options = []): Asset
    {
        $content = $this->readFile($params['file']);
        $filename = $params['filename'] ?? 'file';
        $contentType = $params['content_type'] ?? 'application/octet-stream';

        $file = new \CURLStringFile($content, $filename, $contentType);

        $fields = [];
        if (isset($params['metadata'])) {
            $fields['metadata'] = json_encode($params['metadata'], JSON_THROW_ON_ERROR);
        }
        if (isset($params['external_id'])) {
            $fields['external_id'] = $params['external_id'];
        }

        $result = $this->http->requestMultipart('POST', '/assets', $fields, $file, $options);

        return Asset::fromArray($result['data']);
    }

    /** Retrieves an asset, with a freshly presigned `url` — it changes on every call, so don't cache it past the request. */
    public function retrieve(string $id, array|RequestOptions $options = []): Asset
    {
        $result = $this->http->request('GET', '/assets/' . rawurlencode($id), options: $options);

        return Asset::fromArray($result['data']);
    }

    /** Deletes an asset. */
    public function delete(string $id, array|RequestOptions $options = []): void
    {
        $this->http->request('DELETE', '/assets/' . rawurlencode($id), options: $options);
    }

    /**
     * Lists assets.
     *
     * @param array{limit?: int, starting_after?: string, external_id?: string} $params
     * @return Page<Asset>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/assets', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Asset::fromArray(...), $params);
    }

    /** @param string|resource $file */
    private function readFile(mixed $file): string
    {
        if (\is_string($file)) {
            return $file;
        }
        if (\is_resource($file)) {
            $content = stream_get_contents($file);
            if ($content === false) {
                throw new \InvalidArgumentException('Could not read the given file resource.');
            }

            return $content;
        }

        throw new \InvalidArgumentException('Assets::create() expects "file" to be a string of raw bytes or an open stream resource.');
    }
}
