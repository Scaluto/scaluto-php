<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Generated\Document;
use Scaluto\Tests\Helpers\TestClient;

final class DocumentsTest extends TestCase
{
    private function sampleDocument(string $status): array
    {
        return [
            'id' => 'doc_1',
            'object' => 'document_job',
            'status' => $status,
            'pages' => [
                ['id' => 'pg_1', 'position' => 0, 'status' => $status === 'queued' ? 'queued' : 'succeeded', 'image_url' => null, 'error' => null],
            ],
            'outputs' => ['pdf_url' => $status === 'succeeded' ? 'https://api.scaluto.test/v1/files/doc_1/sig.pdf' : null, 'images' => []],
            'credits_used' => $status === 'succeeded' ? 1 : 0,
            'metadata' => [],
            'external_id' => null,
            'error' => $status === 'failed' ? ['code' => 'render_failed', 'message' => 'Boom'] : null,
            'created_at' => '2026-11-19T10:21:00Z',
            'completed_at' => $status === 'queued' ? null : '2026-11-19T10:21:05Z',
        ];
    }

    public function testCreateIsAlwaysAsynchronousAndReturnsATypedDocument(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(202, $this->sampleDocument('queued'));

        $document = $client->documents->create(['template_id' => 'tpl_1', 'output' => ['modes' => ['pdf']]]);

        self::assertInstanceOf(Document::class, $document);
        self::assertSame('queued', $document->status);
        self::assertFalse($document->isTerminal());
    }

    public function testCreateAndPollStopsOnThePartialTerminalState(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(202, $this->sampleDocument('queued'));
        $transport->enqueueJson(200, $this->sampleDocument('running'));
        $transport->enqueueJson(200, $this->sampleDocument('partial'));

        $document = $client->documents->createAndPoll(
            ['template_id' => 'tpl_1', 'output' => ['modes' => ['images']]],
            pollOptions: ['interval_ms' => 1],
        );

        self::assertSame('partial', $document->status);
        self::assertTrue($document->isTerminal());
        self::assertSame(3, $transport->callCount());
    }

    public function testRetryRequeuesOnlyFailedPages(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleDocument('queued'));

        $document = $client->documents->retry('doc_1');

        self::assertSame('POST', $transport->lastCall()['method']);
        self::assertSame('https://api.scaluto.test/v1/documents/doc_1/retry', $transport->lastCall()['url']);
        self::assertSame('queued', $document->status);
    }

    public function testOutputsPdfUrlIsSurfacedOnSuccess(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleDocument('succeeded'));

        $document = $client->documents->retrieve('doc_1');

        self::assertSame('https://api.scaluto.test/v1/files/doc_1/sig.pdf', $document->outputs->pdfUrl);
        self::assertSame(1, $document->creditsUsed);
    }
}
