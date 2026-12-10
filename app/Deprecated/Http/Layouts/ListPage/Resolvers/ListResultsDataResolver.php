<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\ListPage\Resolvers;

use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\ListPage\ItemQuery;
use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use App\Deprecated\Http\Pages\ListPage\Data\ListResultsData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The rows of one page of a list with where that page stands: it counts the matching rows once and shows the last page
 * when a page past it is asked for, so the count, the rows and the pager always agree.
 *
 * @template TItem
 *
 * @extends PageDataResolver<ListResultsData>
 */
final class ListResultsDataResolver extends PageDataResolver
{
    private const int PAGE_SIZE = 50;

    /**
     * @param  ListPageLayout<TItem>  $page
     */
    private function __construct(
        private readonly ListPageLayout $page,
        private readonly Request $request,
    ) {}

    /**
     * @param  ListPageLayout<*>  $page
     * @return self<*>
     */
    public static function of(ListPageLayout $page): self
    {
        return self::construct(page: $page);
    }

    protected function resolveValue(): ListResultsData
    {
        $matching = $this->page->matchingQuery();
        $total = (clone $matching)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $requestedPage = max(1, $this->request->integer(ListPageLayout::PAGE_PARAMETER, 1));
        $pages = $this->pageOf($matching, min($requestedPage, $lastPage), $total);
        $pages->appends($this->page->listQuery());

        return new ListResultsData(
            items: $this->page->itemsFor($pages->getCollection()),
            pager: ListPagePagerData::fromPaginator($pages),
            total: $total,
            isBlank: $total === 0 && $this->page->isUnnarrowed(),
        );
    }

    /**
     * One page of the matching records: an item query pages what it holds, a database query reads only its page.
     *
     * @param  Builder<covariant Model>|ItemQuery<TItem>  $matching
     * @return LengthAwarePaginator<int, mixed>
     */
    private function pageOf(Builder|ItemQuery $matching, int $page, int $total): LengthAwarePaginator
    {
        if ($matching instanceof Builder) {
            return $matching->paginate(
                self::PAGE_SIZE,
                pageName: ListPageLayout::PAGE_PARAMETER,
                page: $page,
                total: $total,
            );
        }

        $options = [
            'path' => $this->request->url(),
            'pageName' => ListPageLayout::PAGE_PARAMETER,
        ];

        $items = $matching->forPage($page, self::PAGE_SIZE)->get();

        return new LengthAwarePaginator($items, $total, self::PAGE_SIZE, $page, $options);
    }
}
