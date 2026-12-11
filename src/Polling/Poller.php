<?php

declare(strict_types=1);

namespace Scaluto\Polling;

use Scaluto\Exception\TimeoutException;

/**
 * Polls `$fetchResource` until `$isDone` says the resource reached a
 * terminal state, sleeping a fixed interval between calls so a slow render,
 * document job, or workflow run doesn't turn into a request storm. Stops on
 * the first terminal state whether that means success or failure — callers
 * check the resource's own `status`/`error` to tell those apart, exactly as
 * checking it by hand would.
 *
 * Used by every resource's `*AndPoll()`/`poll()` method (see
 * {@see \Scaluto\Resources\Renders}, {@see \Scaluto\Resources\Documents},
 * {@see \Scaluto\Resources\WorkflowRuns}).
 */
final class Poller
{
    /**
     * @template T
     * @param callable(): T $fetchResource
     * @param callable(T): bool $isDone
     * @param array{interval_ms?: int, timeout_ms?: int} $options
     * @return T
     * @throws TimeoutException if `$timeout_ms` elapses before `$isDone` returns true.
     */
    public static function poll(callable $fetchResource, callable $isDone, array $options = []): mixed
    {
        $intervalMs = $options['interval_ms'] ?? 1_000;
        $timeoutMs = $options['timeout_ms'] ?? 120_000;
        $deadline = self::nowMs() + $timeoutMs;
        $sleeper = $options['sleeper'] ?? static function (int $ms): void {
            if ($ms > 0) {
                usleep($ms * 1000);
            }
        };

        while (true) {
            $resource = $fetchResource();
            if ($isDone($resource)) {
                return $resource;
            }

            $remaining = $deadline - self::nowMs();
            if ($remaining <= 0) {
                throw new TimeoutException(sprintf('Polling timed out after %dms without reaching a terminal state', $timeoutMs));
            }

            $sleeper(min($intervalMs, $remaining));
        }
    }

    private static function nowMs(): int
    {
        return (int) (microtime(true) * 1000);
    }
}
