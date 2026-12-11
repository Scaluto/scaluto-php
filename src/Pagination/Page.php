<?php

declare(strict_types=1);

namespace Scaluto\Pagination;

/**
 * One page of a cursor-paginated list endpoint, per docs/api.md#pagination.
 * `$items` holds this page's objects, already converted to their generated
 * DTO type by the resource method that built this page.
 *
 * It is also directly iterable — `foreach ($page as $item)` iterates just
 * this page — and, via {@see items()}, the source of a lazy iterator that
 * walks every following page automatically:
 *
 * ```php
 * $page = $client->templates->list();
 * foreach ($page as $template) { /* this page only *\/ }
 *
 * foreach ($client->templates->list()->items() as $template) { /* every page *\/ }
 * ```
 *
 * @template T
 * @implements \IteratorAggregate<int, T>
 */
final class Page implements \IteratorAggregate, \Countable
{
    /**
     * @param list<T> $items
     * @param \Closure(string): Page<T> $fetchNext Fetches the page starting after a given cursor.
     */
    public function __construct(
        private readonly array $items,
        private readonly bool $hasMore,
        private readonly ?string $nextCursor,
        private readonly \Closure $fetchNext,
    ) {
    }

    /** @return list<T> This page's items only. */
    public function getItems(): array
    {
        return $this->items;
    }

    public function hasMore(): bool
    {
        return $this->hasMore;
    }

    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    /** Fetches the next page by hand, or null once {@see hasMore()} is false. */
    public function getNextPage(): ?self
    {
        if (!$this->hasMore || $this->nextCursor === null) {
            return null;
        }

        return ($this->fetchNext)($this->nextCursor);
    }

    /**
     * A lazy generator over every item on this page and every page after it,
     * fetching each subsequent page only once the previous one is exhausted
     * — it never loads the whole collection into memory up front.
     *
     * @return \Generator<int, T>
     */
    public function items(): \Generator
    {
        $page = $this;
        while (true) {
            yield from $page->items;
            $next = $page->getNextPage();
            if ($next === null) {
                return;
            }
            $page = $next;
        }
    }

    /**
     * Collects every remaining item (this page and all following ones) into
     * one array. Only use this when the collection is known to be bounded.
     *
     * @return list<T>
     */
    public function toArray(): array
    {
        return iterator_to_array($this->items(), false);
    }

    /** @return \Iterator<int, T> Iterating a Page directly walks only this page's items — use {@see items()} to span every page. */
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}
