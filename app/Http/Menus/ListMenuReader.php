<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageLinkData;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;

/**
 * The menu of a list page: its actions, its views and its filters, with what the enabled domains add to page menus.
 */
final readonly class ListMenuReader
{
    public function __construct(private ContextMenuRegistry $menus, private CurrentActor $viewer) {}

    /**
     * The groups of the page itself.
     *
     * @param  PageActionSetData  $actions
     * @param  list<PageActionData>  $views
     * @param  list<PageLinkData>  $filters
     * @return list<MenuGroupData>
     */
    public function groupsOf(PageActionSetData $actions, array $views, array $filters): array
    {
        return [
            ...$actions->menuGroups(),
            MenuGroupData::ofActions('views', $views),
            MenuGroupData::ofActions('filters', array_map(self::actionOf(...), $filters)),
        ];
    }

    /**
     * The menu with the groups, for the page at the address, which gives it its forms itself.
     *
     * @param  list<MenuGroupData>  $groups
     * @param  string  $href
     * @return MenuData
     */
    public function menuOf(array $groups, string $href): MenuData
    {
        $menu = PageMenu::from($groups, [], $href);
        $request = MenuRequest::of(PageMenu::KEY, $menu->subject, $this->viewer->actor());

        return $this->menus->withExtensions($menu, $request);
    }

    /**
     * The action that follows a link of the page.
     */
    private static function actionOf(PageLinkData $link): PageActionData
    {
        return PageActionData::visit($link->label, $link->href);
    }
}
