<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Tests\Helpers\TestClient;

/**
 * One happy-path test per remaining resource that isn't already covered by
 * its own dedicated test file (Renders, Documents, Workflows, Assets,
 * Templates, Webhooks) — Account, Files, BulkJobs, Connections, Projects,
 * Folders, Fonts and Events.
 */
final class MiscResourcesTest extends TestCase
{
    public function testAccountMe(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, [
            'object' => 'account',
            'workspace' => ['id' => 'ws_1', 'name' => 'Acme Inc'],
            'key' => ['id' => 'key_1', 'name' => 'Zapier', 'created_at' => '2026-09-01T00:00:00Z'],
            'scopes' => ['renders:write'],
            'permissions' => null,
            'plan' => 'growth',
            'credits_remaining' => 1432,
            'credits_renew_at' => '2026-12-01T00:00:00Z',
        ]);

        $me = $client->account->me();

        self::assertTrue($me->isApiKeyCaller());
        self::assertSame('growth', $me->plan);
        self::assertSame('https://api.scaluto.test/v1/me', $transport->lastCall()['url']);
    }

    public function testAccountPlanUsageAndLedger(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'plan', 'id' => 'growth', 'name' => 'Growth', 'monthly_credits' => 5000, 'credits_remaining' => 1432, 'renews_at' => '2026-12-01T00:00:00Z', 'paid_through' => null]);
        $plan = $client->account->getPlan();
        self::assertSame('Growth', $plan->name);

        $transport->enqueueJson(200, ['object' => 'list', 'data' => [['day' => '2026-11-01', 'images' => 10, 'credits' => 10]], 'has_more' => false, 'next_cursor' => null]);
        $usage = $client->account->getUsage(['from' => '2026-11-01', 'to' => '2026-11-30']);
        self::assertIsArray($usage);
        self::assertSame(10, $usage[0]->images);

        $transport->enqueueJson(200, ['object' => 'list', 'data' => [['id' => 'cl_1', 'object' => 'credit_ledger_entry', 'delta' => -1, 'pool' => 'grant', 'reason' => 'render', 'ref_type' => 'render', 'ref_id' => 'rnd_1', 'created_at' => '2026-11-01T00:00:00Z']], 'has_more' => false, 'next_cursor' => null]);
        $ledger = $client->account->getCreditsLedger();
        self::assertSame(-1, $ledger->getItems()[0]->delta);
    }

    public function testAccountMembersAndAuditLogNeedSensitiveScopes(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(403, ['error' => ['code' => 'forbidden', 'message' => 'members:manage required']]);
        $this->expectException(\Scaluto\Exception\PermissionException::class);
        $client->account->listMembers();
    }

    public function testFilesRetrievesRawBytesForThePublicSignedUrl(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueue(new \Scaluto\Http\HttpResponse(200, ['content-type' => 'image/png'], "\x89PNG\x0d\x0a"));

        $file = $client->files->retrieve('rnd_1', 'sig123');

        self::assertSame('image/png', $file['content_type']);
        self::assertStringStartsWith("\x89PNG", $file['content']);
        self::assertSame('https://api.scaluto.test/v1/files/rnd_1/sig123', $transport->lastCall()['url']);
    }

    public function testBulkJobsCreateUpdateCompleteAndDelete(): void
    {
        [$client, $transport] = TestClient::create();
        $job = ['id' => 'bulk_1', 'object' => 'bulk_job', 'template_id' => 'tpl_1', 'template_name' => 'Digest', 'file_name' => 'rows.csv', 'format' => 'png', 'width' => 1200, 'height' => 630, 'total_records' => 10, 'rendered_count' => 0, 'failed_count' => 0, 'status' => 'awaiting_approval', 'folder_id' => null, 'created_at' => '2026-11-01T00:00:00Z', 'updated_at' => '2026-11-01T00:00:00Z'];

        $transport->enqueueJson(201, $job);
        $created = $client->bulkJobs->create(['file_name' => 'rows.csv', 'csv' => "name\nAlice\n"]);
        self::assertSame('bulk_1', $created->id);

        $transport->enqueueJson(200, [...$job, 'status' => 'running']);
        $updated = $client->bulkJobs->update('bulk_1', ['status' => 'running']);
        self::assertSame('running', $updated->status);

        $transport->enqueueJson(200, [...$job, 'status' => 'complete']);
        $completed = $client->bulkJobs->complete('bulk_1');
        self::assertSame('complete', $completed->status);

        $transport->enqueueEmpty(204);
        $client->bulkJobs->delete('bulk_1');
        self::assertSame('DELETE', $transport->lastCall()['method']);
    }

    public function testConnectionsListAndTest(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [
            ['id' => 'con_1', 'object' => 'connection', 'provider' => 'google', 'label' => 'Marketing', 'account' => 'me@acme.com', 'status' => 'connected', 'last_error' => null, 'expires_at' => null, 'shared' => true, 'created_at' => '2026-11-01T00:00:00Z', 'updated_at' => '2026-11-01T00:00:00Z'],
        ], 'has_more' => false, 'next_cursor' => null]);

        $connections = $client->connections->list();
        self::assertIsArray($connections);
        self::assertSame('google', $connections[0]->provider);

        $transport->enqueueJson(200, ['ok' => true, 'message' => 'Connected']);
        $result = $client->connections->test('con_1');
        self::assertTrue($result['ok']);
    }

    public function testProjectsAndFoldersAndAnalytics(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [
            ['id' => 'prj_1', 'object' => 'project', 'name' => 'Marketing', 'folder_count' => 2, 'image_count' => 100, 'last_render_at' => null, 'created_at' => '2026-11-01T00:00:00Z', 'updated_at' => '2026-11-01T00:00:00Z'],
        ], 'has_more' => false, 'next_cursor' => null]);
        $projects = $client->projects->list();
        self::assertSame('Marketing', $projects->getItems()[0]->name);

        $transport->enqueueJson(200, [
            'project' => ['id' => 'prj_1', 'object' => 'project', 'name' => 'Marketing', 'folder_count' => 2, 'image_count' => 100, 'last_render_at' => null, 'created_at' => '2026-11-01T00:00:00Z', 'updated_at' => '2026-11-01T00:00:00Z'],
            'since' => '2026-10-01T00:00:00Z', 'until' => '2026-11-01T00:00:00Z', 'days' => 30,
            'window' => ['images' => 100], 'all_time' => ['images' => 500], 'previous_window_images' => 80,
            'daily' => [], 'formats' => [], 'sources' => [], 'templates' => [],
        ]);
        $analytics = $client->projects->analytics('prj_1', ['days' => 30]);
        self::assertSame(30, $analytics->days);
        self::assertStringContainsString('days=30', $transport->lastCall()['url']);

        $transport->enqueueJson(200, ['object' => 'list', 'data' => [
            ['id' => 'fld_1', 'object' => 'folder', 'project_id' => 'prj_1', 'project_name' => 'Marketing', 'name' => 'Q4', 'image_count' => 10, 'created_at' => '2026-11-01T00:00:00Z', 'updated_at' => '2026-11-01T00:00:00Z'],
        ], 'has_more' => false, 'next_cursor' => null]);
        $folders = $client->folders->list(['project_id' => 'prj_1']);
        self::assertSame('Q4', $folders->getItems()[0]->name);
    }

    public function testFontsListIsAPlainArray(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [['family' => 'Inter', 'category' => 'sans-serif']], 'has_more' => false, 'next_cursor' => null]);

        $fonts = $client->fonts->list();

        self::assertIsArray($fonts);
        self::assertSame('Inter', $fonts[0]->family);
    }

    public function testEventsListAndRetrieve(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [
            ['id' => 'evt_1', 'object' => 'event', 'type' => 'render.completed', 'created_at' => '2026-11-01T00:00:00Z', 'workspace_id' => 'ws_1', 'data' => ['object' => ['id' => 'rnd_1']]],
        ], 'has_more' => false, 'next_cursor' => null]);
        $page = $client->events->list(['type' => ['render.completed']]);
        self::assertSame('render.completed', $page->getItems()[0]->type);
        self::assertSame(['id' => 'rnd_1'], $page->getItems()[0]->object());

        $transport->enqueueJson(200, ['id' => 'evt_1', 'object' => 'event', 'type' => 'render.completed', 'created_at' => '2026-11-01T00:00:00Z', 'workspace_id' => 'ws_1', 'data' => ['object' => ['id' => 'rnd_1']]]);
        $event = $client->events->retrieve('evt_1');
        self::assertSame('evt_1', $event->id);
    }
}
