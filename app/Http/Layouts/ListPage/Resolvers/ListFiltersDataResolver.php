<?php

declare(strict_types=1);

namespace App\Http\Layouts\ListPage\Resolvers;

use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Pages\ListPage\Data\ListFiltersData;
use App\Http\Pages\PageDataResolver;

/**
 * What narrows a list: its filter choices, such as the followers of the sequence runs, and its search.
 *
 * @extends PageDataResolver<ListFiltersData>
 */
final class ListFiltersDataResolver extends PageDataResolver
{
    /**
     * @param  ListPageLayout<*>  $page
     */
    private function __construct(private readonly ListPageLayout $page) {}

    /**
     * @param  ListPageLayout<*>  $page
     */
    public static function of(ListPageLayout $page): self
    {
        return self::construct(page: $page);
    }

    protected function resolveValue(): ListFiltersData
    {
        return new ListFiltersData(
            listHref: $this->page->pageListHref(),
            choices: $this->page->pageFilterChoices(),
            search: $this->page->pageSearch(),
        );
    }
}
