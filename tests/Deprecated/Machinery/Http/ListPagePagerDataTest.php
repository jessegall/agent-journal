<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Http;

use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The one adapter from Laravel's paginator to a list's pager: the wire keeps the paginator's own addresses, the page
 * shown has no address, and an empty list stands on page one of one with no address at all.
 */
#[TestsMachinery(ListPagePagerData::class)]
final class ListPagePagerDataTest extends TestCase
{
    private const string PATH = '/reminders';

    public function test_a_middle_page_names_every_address_the_paginator_gives_with_the_query_kept(): void
    {
        $pager = ListPagePagerData::fromPaginator($this->pages(total: 75, page: 2));

        $this->assertSame([
            'page' => 2,
            'lastPage' => 3,
            'first_page_url' => self::PATH.'?q=call&page=1',
            'prev_page_url' => self::PATH.'?q=call&page=1',
            'next_page_url' => self::PATH.'?q=call&page=3',
            'last_page_url' => self::PATH.'?q=call&page=3',
        ], $pager->toArray());
    }

    public function test_the_last_page_disables_next_and_last(): void
    {
        $pager = ListPagePagerData::fromPaginator($this->pages(total: 75, page: 3));

        $this->assertSame([3, 3, null, null], [$pager->page, $pager->lastPage, $pager->nextPageUrl, $pager->lastPageUrl]);
        $this->assertSame(self::PATH.'?q=call&page=2', $pager->previousPageUrl);
    }

    public function test_no_match_is_page_one_of_one_with_every_address_null(): void
    {
        $pager = ListPagePagerData::fromPaginator($this->pages(total: 0, page: 1));

        $this->assertSame(
            ['page' => 1, 'lastPage' => 1, 'first_page_url' => null, 'prev_page_url' => null, 'next_page_url' => null,
                'last_page_url' => null],
            $pager->toArray(),
        );
    }

    /** @return LengthAwarePaginator<int, int> */
    private function pages(int $total, int $page): LengthAwarePaginator
    {
        $pages = new LengthAwarePaginator([], $total, 25, $page, ['path' => self::PATH]);

        return $pages->appends(['q' => 'call']);
    }
}
