<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\ListPage\Resolvers;

use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\Pages\PageDataResolver;

/**
 * The key of the row the route selects, or none.
 *
 * @extends PageDataResolver<string|null>
 */
final class ListSelectedKeyDataResolver extends PageDataResolver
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

    protected function resolveValue(): string|null
    {
        return $this->page->pageSelectedKey();
    }
}
