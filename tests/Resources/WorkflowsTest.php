<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Exception\TimeoutException;
use Scaluto\Tests\Helpers\TestClient;

final class WorkflowsTest extends TestCase
{
    private function sampleWorkflow(bool $enabled = true): array
    {
        return [
            'id' => 'wf_1',
            'object' => 'workflow',
            'name' => 'Daily digest',
            'template_id' => 'tpl_1',
            'template_name' => 'Digest',
            'format' => 'png',
            'width' => 1200,
            'height' => 630,
            'trigger' => 'schedule',
            'enabled' => $enabled,
            'created_at' => '2026-11-01T00:00:00Z',
        ];
    }

    private function sampleRun(string $status): array
    {
        return [
            'id' => 'run_1',
            'object' => 'workflow_run',
            'workflow_id' => 'wf_1',
            'status' => $status,
            'fired_by' => 'api',
            'render_id' => $status === 'succeeded' ? 'rnd_1' : null,
            'created_at' => '2026-11-01T00:00:00Z',
            'completed_at' => $status === 'queued' ? null : '2026-11-01T00:00:05Z',
            'error' => null,
        ];
    }

    public function testCreateSendsIdempotencyKeyAndReturnsAWorkflow(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleWorkflow());

        $workflow = $client->workflows->create(['name' => 'Daily digest', 'template_id' => 'tpl_1'], ['idempotency_key' => 'wf-key']);

        self::assertSame('wf_1', $workflow->id);
        self::assertSame('schedule', $workflow->trigger);
        self::assertSame('wf-key', $transport->lastCall()['headers']['Idempotency-Key']);
    }

    public function testPauseAndResumeToggleEnabledWithoutExtraFields(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleWorkflow(enabled: false));
        $paused = $client->workflows->pause('wf_1');
        self::assertFalse($paused->enabled);
        self::assertSame('https://api.scaluto.test/v1/workflows/wf_1/pause', $transport->lastCall()['url']);

        $transport->enqueueJson(200, $this->sampleWorkflow(enabled: true));
        $resumed = $client->workflows->resume('wf_1');
        self::assertTrue($resumed->enabled);
    }

    public function testTriggerReturns409AsAConflictWhenPaused(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(409, ['error' => ['code' => 'conflict', 'message' => 'The workflow is paused']]);

        $this->expectException(\Scaluto\Exception\ConflictException::class);
        $client->workflows->runs->trigger('wf_1');
    }

    public function testTriggerAndPollWaitsForATerminalRunStatus(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(202, $this->sampleRun('queued'));
        $transport->enqueueJson(200, $this->sampleRun('running'));
        $transport->enqueueJson(200, $this->sampleRun('delivering'));
        $transport->enqueueJson(200, $this->sampleRun('succeeded'));

        $run = $client->workflows->runs->triggerAndPoll('wf_1', pollOptions: ['interval_ms' => 1]);

        self::assertSame('succeeded', $run->status);
        self::assertSame('rnd_1', $run->renderId);
        self::assertSame(4, $transport->callCount());
    }

    public function testTriggerAndPollStopsOnSkippedJustLikeAnySuccessState(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(202, $this->sampleRun('skipped'));

        $run = $client->workflows->runs->triggerAndPoll('wf_1');

        self::assertSame('skipped', $run->status);
        self::assertSame(1, $transport->callCount());
    }

    public function testRunPollTimesOut(): void
    {
        [$client, $transport] = TestClient::create();
        for ($i = 0; $i < 50; $i++) {
            $transport->enqueueJson(200, $this->sampleRun('running'));
        }

        $this->expectException(TimeoutException::class);
        $client->workflows->runs->poll('wf_1', 'run_1', pollOptions: ['interval_ms' => 1, 'timeout_ms' => 5]);
    }

    public function testRetrieveReturnsWorkflowDetailWithInputs(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleWorkflow() + ['inputs' => [['name' => 'title', 'type' => 'string', 'default' => 'Hello']]]);

        $detail = $client->workflows->retrieve('wf_1');

        self::assertSame([['name' => 'title', 'type' => 'string', 'default' => 'Hello']], $detail->inputs);
        self::assertSame('wf_1', $detail->id);
    }
}
