<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Sources;

use App\Http\AppContext\NavigationItemData;
use App\Http\AppContext\Resolvers\NavigationDataResolver;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Override;

/**
 * The pages of the side navigation.
 */
final readonly class PageSpotlight implements SpotlightSource
{
    public function __construct(private NavigationDataResolver $navigation) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        return array_map($this->itemOf(...), self::withChildren($this->navigation->resolve()->items));
    }

    /**
     * The pages, each followed by those under it.
     *
     * @param  list<NavigationItemData>  $pages
     * @return list<NavigationItemData>
     */
    private static function withChildren(array $pages): array
    {
        $all = [];

        foreach ($pages as $page) {
            array_push($all, $page, ...self::withChildren($page->children));
        }

        return $all;
    }

    /**
     * The line that opens the page.
     */
    private function itemOf(NavigationItemData $page): SpotlightItemData
    {
        $visit = PageActionData::visit($page->label, $page->entryUrl)->withIcon($page->icon);
        $item = MenuItemData::fromPageActionData($visit);

        return SpotlightItemData::of(SpotlightType::Page, $item, $page->words);
    }
}
