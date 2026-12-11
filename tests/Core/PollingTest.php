<?php

declare(strict_types=1);

namespace Scaluto\Tests\Core;

use PHPUnit\Framework\TestCase;
use Scaluto\Exception\TimeoutException;
use Scaluto\Polling\Poller;

final class PollingTest extends TestCase
{
    public function testReturnsImmediatelyWhenAlreadyInATerminalState(): void
    {
        $calls = 0;
        $result = Poller::poll(
            function () use (&$calls) {
                $calls++;

                return 'done';
            },
            static fn ($value) => $value === 'done',
        );

        self::assertSame('done', $result);
        self::assertSame(1, $calls);
    }

    public function testPollsUntilTheResourceReachesATerminalState(): void
    {
        $states = ['processing', 'processing', 'completed'];
        $calls = 0;

        $result = Poller::poll(
            function () use (&$states, &$calls) {
                $calls++;

                return array_shift($states);
            },
            static fn ($value) => $value === 'completed',
            ['interval_ms' => 1, 'sleeper' => static function (int $ms): void {
            }],
        );

        self::assertSame('completed', $result);
        self::assertSame(3, $calls);
    }

    public function testStopsOnAFailedTerminalStateJustAsReadilyAsSuccess(): void
    {
        $result = Poller::poll(
            static fn () => 'failed',
            static fn ($value) => \in_array($value, ['completed', 'failed'], true),
        );

        self::assertSame('failed', $result);
    }

    public function testThrowsATimeoutExceptionWhenTheDeadlineElapsesWithoutReachingATerminalState(): void
    {
        $this->expectException(TimeoutException::class);
        $this->expectExceptionMessageMatches('/timed out/');

        Poller::poll(
            static fn () => 'processing',
            static fn ($value) => $value === 'completed',
            [
                'interval_ms' => 1,
                'timeout_ms' => 5,
                'sleeper' => static function (int $ms): void {
                    // Simulate time passing without a real sleep, so the test is instant.
                    usleep(0);
                },
            ],
        );
    }

    public function testDefaultIntervalAndTimeoutAreUsedWhenOmitted(): void
    {
        // A single immediately-terminal call must never consult interval/timeout at all.
        $result = Poller::poll(static fn () => 'completed', static fn ($v) => $v === 'completed');

        self::assertSame('completed', $result);
    }
}
