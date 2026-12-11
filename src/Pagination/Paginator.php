<?php

declare(strict_types=1);

namespace Scaluto\Pagination;

/**
 * Builds a {@see Page} from one `{object: "list", data, has_more,
 * next_cursor}` envelope (docs/api.md#pagination) and wires up its lazy
 * "fetch the next page" closure — the one piece of logic every paginated
 * resource method shares.
 */
final class Paginator
{
    /**
     * @template T
     * @param callable(array<string, mixed>): array{data: list<array<string, mixed>>, has_more: bool, next_cursor: string|null} $fetch
     *   Issues the `GET` for one page of raw (still-array) results.
     * @param callable(array<string, mixed>): T $itemFactory Converts one raw row into its DTO.
     * @param array<string, mixed> $params Base query params (any filters, plus `limit`/`starting_after`).
     * @return Page<T>
     */
    public static function paginate(callable $fetch, callable $itemFactory, array $params): Page
    {
        $envelope = $fetch($params);
        $items = array_map($itemFactory, $envelope['data']);

        $fetchNext = static function (string $cursor) use ($fetch, $itemFactory, $params): Page {
            return self::paginate($fetch, $itemFactory, [...$params, 'starting_after' => $cursor]);
        };

        return new Page($items, (bool) $envelope['has_more'], $envelope['next_cursor'], \Closure::fromCallable($fetchNext));
    }
}
