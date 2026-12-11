<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Generated\Asset;
use Scaluto\Tests\Helpers\TestClient;

final class AssetsTest extends TestCase
{
    private function sampleAsset(): array
    {
        return [
            'id' => 'ast_1',
            'object' => 'asset',
            'name' => 'logo.png',
            'url' => 'https://api.scaluto.test/v1/assets/ast_1/presigned',
            'content_type' => 'image/png',
            'size_bytes' => 1234,
            'metadata' => ['brand' => 'acme'],
            'external_id' => 'brand-logo',
            'created_at' => '2026-11-01T00:00:00Z',
        ];
    }

    public function testUploadsRawBytesAsMultipartFormData(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleAsset());

        $asset = $client->assets->create([
            'file' => "\x89PNG-fake-bytes",
            'filename' => 'logo.png',
            'content_type' => 'image/png',
            'metadata' => ['brand' => 'acme'],
            'external_id' => 'brand-logo',
        ]);

        self::assertInstanceOf(Asset::class, $asset);
        self::assertSame('ast_1', $asset->id);
        self::assertSame('image/png', $asset->contentType);

        $call = $transport->lastCall();
        self::assertSame('POST', $call['method']);
        self::assertSame('https://api.scaluto.test/v1/assets', $call['url']);
        self::assertArrayNotHasKey('Content-Type', $call['headers'], 'curl must compute the multipart boundary itself.');
        self::assertInstanceOf(\CURLStringFile::class, $call['body']['file']);
        self::assertSame('{"brand":"acme"}', $call['body']['metadata']);
        self::assertSame('brand-logo', $call['body']['external_id']);
    }

    public function testUploadsFromAnOpenStreamResource(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleAsset());

        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, 'raw-stream-bytes');
        rewind($stream);

        $client->assets->create(['file' => $stream, 'filename' => 'logo.png']);
        fclose($stream);

        self::assertInstanceOf(\CURLStringFile::class, $transport->lastCall()['body']['file']);
    }

    public function testCreateSupportsAnIdempotencyKey(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleAsset());

        $client->assets->create(['file' => 'bytes', 'filename' => 'a.png'], ['idempotency_key' => 'asset-key']);

        self::assertSame('asset-key', $transport->lastCall()['headers']['Idempotency-Key']);
    }

    public function testRejectsAFileParamThatIsNeitherAStringNorAResource(): void
    {
        [$client] = TestClient::create();

        $this->expectException(\InvalidArgumentException::class);
        $client->assets->create(['file' => 12345]);
    }

    public function testRetrieveReturnsAFreshlyPresignedUrl(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleAsset());

        $asset = $client->assets->retrieve('ast_1');

        self::assertSame('https://api.scaluto.test/v1/assets/ast_1/presigned', $asset->url);
    }

    public function testDeleteSendsADeleteRequest(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueEmpty(204);

        $client->assets->delete('ast_1');

        self::assertSame('DELETE', $transport->lastCall()['method']);
    }

    public function testListReturnsAPaginatedPageOfAssets(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [$this->sampleAsset()], 'has_more' => false, 'next_cursor' => null]);

        $page = $client->assets->list(['external_id' => 'brand-logo']);

        self::assertCount(1, $page);
        self::assertSame('ast_1', $page->getItems()[0]->id);
    }
}
