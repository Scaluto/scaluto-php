<?php

declare(strict_types=1);

namespace Scaluto\Tests\Core;

use PHPUnit\Framework\TestCase;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;

final class PaginationTest extends TestCase
{
    /** @return array<string, array{data: list<array{n: int}>, has_more: bool, next_cursor: ?string}> */
    private function threePageDataset(): array
    {
        return [
            'a' => ['data' => [['n' => 1], ['n' => 2]], 'has_more' => true, 'next_cursor' => 'cursor_b'],
            'b' => ['data' => [['n' => 3]], 'has_more' => true, 'next_cursor' => 'cursor_c'],
            'c' => ['data' => [['n' => 4]], 'has_more' => false, 'next_cursor' => null],
        ];
    }

    /** @return Page<int> */
    private function buildPage(array &$calls): Page
    {
        $dataset = $this->threePageDataset();
        $fetch = function (array $params) use (&$calls, $dataset): array {
            $calls[] = $params;
            $key = $params['starting_after'] ?? 'a';
            $cursorToKey = ['a' => 'a', 'cursor_b' => 'b', 'cursor_c' => 'c'];

            return $dataset[$cursorToKey[$key]];
        };

        return Paginator::paginate($fetch, static fn (array $row) => $row['n'], ['limit' => 2]);
    }

    public function testFirstPageIsAvailableEagerlyWithoutFetchingFurtherPages(): void
    {
        $calls = [];
        $page = $this->buildPage($calls);

        self::assertSame([1, 2], $page->getItems());
        self::assertTrue($page->hasMore());
        self::assertSame('cursor_b', $page->getNextCursor());
        self::assertCount(1, $calls, 'Building the first page must not eagerly fetch the next one.');
    }

    public function testManualGetNextPageFetchesOnePageAtATime(): void
    {
        $calls = [];
        $page = $this->buildPage($calls);

        $second = $page->getNextPage();
        self::assertNotNull($second);
        self::assertSame([3], $second->getItems());
        self::assertTrue($second->hasMore());

        $third = $second->getNextPage();
        self::assertNotNull($third);
        self::assertSame([4], $third->getItems());
        self::assertFalse($third->hasMore());

        self::assertNull($third->getNextPage());
        self::assertCount(3, $calls);
    }

    public function testIteratingThePageDirectlyOnlyWalksItsOwnItems(): void
    {
        $calls = [];
        $page = $this->buildPage($calls);

        self::assertSame([1, 2], iterator_to_array($page, false));
    }

    public function testItemsGeneratorWalksEveryPageLazily(): void
    {
        $calls = [];
        $page = $this->buildPage($calls);

        $seen = [];
        foreach ($page->items() as $item) {
            $seen[] = $item;
            if (\count($seen) === 1) {
                // Only the first page should have been fetched so far.
                self::assertCount(1, $calls);
            }
        }

        self::assertSame([1, 2, 3, 4], $seen);
        self::assertCount(3, $calls);
    }

    public function testToArrayCollectsEveryItemAcrossAllPages(): void
    {
        $calls = [];
        $page = $this->buildPage($calls);

        self::assertSame([1, 2, 3, 4], $page->toArray());
    }

    public function testCountReflectsOnlyThisPage(): void
    {
        $calls = [];
        $page = $this->buildPage($calls);

        self::assertCount(2, $page);
    }

    public function testASinglePageWithNoMoreDataNeverFetchesAgain(): void
    {
        $calls = [];
        $fetch = function (array $params) use (&$calls): array {
            $calls[] = $params;

            return ['data' => [['n' => 1]], 'has_more' => false, 'next_cursor' => null];
        };

        $page = Paginator::paginate($fetch, static fn (array $row) => $row['n'], []);

        self::assertNull($page->getNextPage());
        self::assertSame([1], $page->toArray());
        self::assertCount(1, $calls);
    }
}
