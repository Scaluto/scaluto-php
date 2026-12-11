<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Generated\Template;
use Scaluto\Generated\TemplateDetail;
use Scaluto\Tests\Helpers\TestClient;

final class TemplatesTest extends TestCase
{
    private function sampleTemplate(): array
    {
        return [
            'id' => 'tpl_1',
            'object' => 'template',
            'name' => 'Launch announcement',
            'width' => 1200,
            'height' => 630,
            'thumbnail_url' => 'https://api.scaluto.test/thumb.png',
            'metadata' => [],
            'external_id' => null,
            'created_at' => '2026-10-01T12:00:00Z',
            'updated_at' => '2026-11-10T09:30:00Z',
        ];
    }

    public function testCreateSendsTheBodyVerbatimAndReturnsATemplate(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleTemplate());

        $template = $client->templates->create(['name' => 'Launch announcement', 'html_structure' => '<div></div>']);

        self::assertInstanceOf(Template::class, $template);
        self::assertSame('tpl_1', $template->id);
        $sentBody = json_decode($transport->lastCall()['body'], true);
        self::assertSame('Launch announcement', $sentBody['name']);
    }

    public function testRetrieveReturnsTemplateDetailWithElementsAndPages(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleTemplate() + [
            'elements' => [
                ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'default' => 'Launch day', 'properties' => ['text', 'color']],
            ],
            'elements_known' => true,
            'pages' => [
                ['id' => 'pg_1', 'position' => 0, 'name' => null, 'width' => 1200, 'height' => 630, 'visible' => true],
            ],
        ]);

        $detail = $client->templates->retrieve('tpl_1');

        self::assertInstanceOf(TemplateDetail::class, $detail);
        self::assertTrue($detail->elementsKnown);
        self::assertCount(1, $detail->elements);
        self::assertSame('title', $detail->elements[0]->name);
        self::assertCount(1, $detail->pages);
        self::assertSame('pg_1', $detail->pages[0]->id);
    }

    public function testUpdateSendsAPartialPatchBody(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleTemplate());

        $client->templates->update('tpl_1', ['tags' => ['seasonal']]);

        self::assertSame('PATCH', $transport->lastCall()['method']);
        self::assertSame(['tags' => ['seasonal']], json_decode($transport->lastCall()['body'], true));
    }

    public function testDeleteSendsADeleteRequestToTheTemplatePath(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueEmpty(204);

        $client->templates->delete('tpl_1');

        self::assertSame('https://api.scaluto.test/v1/templates/tpl_1', $transport->lastCall()['url']);
    }

    public function testDeleteConflictIsSurfacedAsConflictException(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(409, ['error' => ['code' => 'conflict', 'message' => 'In use by an enabled workflow']]);

        $this->expectException(\Scaluto\Exception\ConflictException::class);
        $client->templates->delete('tpl_1');
    }

    public function testImportSavesPastedHtmlAsATemplate(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleTemplate());

        $template = $client->templates->import(['name' => 'Imported', 'html_structure' => '<div>Hi</div>']);

        self::assertSame('https://api.scaluto.test/v1/templates/import', $transport->lastCall()['url']);
        self::assertSame('tpl_1', $template->id);
    }

    public function testGenerateReturnsAnUnsavedDraftWithNoId(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, [
            'name' => 'AI draft',
            'doc' => ['layers' => []],
            'width' => 1200,
            'height' => 630,
            'credits_used' => 2,
            'credits_remaining' => 98,
            'model' => 'scaluto-design-v1',
        ]);

        $draft = $client->templates->generate(['description' => 'A birthday card']);

        self::assertSame('AI draft', $draft->name);
        self::assertSame(2, $draft->creditsUsed);
        self::assertSame(['layers' => []], $draft->doc);
    }

    public function testGenerateInsufficientCreditsMapsToInsufficientCreditsException(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(402, ['error' => ['code' => 'insufficient_credits', 'message' => 'Empty balance.']]);

        $this->expectException(\Scaluto\Exception\InsufficientCreditsException::class);
        $client->templates->generate(['description' => 'A birthday card']);
    }

    public function testVersionsListsATemplatesVersionsAsAPaginatedPage(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, [
            'object' => 'list',
            'data' => [
                ['id' => 'tpv_1', 'object' => 'template_version', 'version' => 2, 'status' => 'published', 'created_at' => '2026-11-01T00:00:00Z', 'published_at' => '2026-11-02T00:00:00Z'],
            ],
            'has_more' => false,
            'next_cursor' => null,
        ]);

        $page = $client->templates->versions->list('tpl_1');

        self::assertSame('https://api.scaluto.test/v1/templates/tpl_1/versions', $transport->lastCall()['url']);
        self::assertSame(2, $page->getItems()[0]->version);
    }

    public function testListPassesQueryFiltersThrough(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [], 'has_more' => false, 'next_cursor' => null]);

        $client->templates->list(['q' => 'launch', 'external_id' => 'camp-1']);

        $url = $transport->lastCall()['url'];
        self::assertStringContainsString('q=launch', $url);
        self::assertStringContainsString('external_id=camp-1', $url);
    }
}
