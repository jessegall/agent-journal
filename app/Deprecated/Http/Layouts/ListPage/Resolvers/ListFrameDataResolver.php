<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\ListPage\Resolvers;

use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\Pages\ListPage\Data\ListFrameData;
use App\Deprecated\Http\Pages\PageDataResolver;

/**
 * What frames a list: the page's title, actions, views, note, notices, components and creation forms, none of which
 * counts, pages or filters the list.
 *
 * @extends PageDataResolver<ListFrameData>
 */
final class ListFrameDataResolver extends PageDataResolver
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

    protected function resolveValue(): ListFrameData
    {
        return new ListFrameData(
            title: $this->page->pageTitle(),
            actions: $this->page->pageActions(),
            views: $this->page->pageViews(),
            note: $this->page->pageNote(),
            empty: $this->page->pageEmptyNotice(),
            start: $this->page->pageStartNotice(),
            itemComponent: $this->page->pageItemComponent(),
            slotComponent: $this->page->pageSlotComponent(),
            forms: $this->page->pageForms(),
        );
    }
}
