<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Controllers\RenderPageController;
use App\Http\Data\CreationFormData;
use App\Http\Menus\Actions\OpenSearchMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Pages\PageObject;
use Illuminate\Http\Request;
use Override;

/**
 * The menu of the open page, for a place on it that has no menu of its own: what the page has itself, such as its new
 * records, views and filters, then the search every page offers.
 */
final readonly class PageMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'page';

    public function __construct(private Request $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * The menu of the page the request is on, under the address it names; none for a route that draws no page.
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->openPage()->map(static fn (PageObject $page): MenuData => self::of($page, $request->subject));
    }

    /**
     * The menu of the page at the address: the groups the page adds, then the search.
     */
    public static function of(PageObject $page, string $address): MenuData
    {
        return self::from($page->menuGroups(), $page->menuForms(), $address);
    }

    /**
     * The menu of the page at the address from the groups and forms the page already made, then the search.
     *
     * @param  list<MenuGroupData>  $groups
     * @param  list<CreationFormData>  $forms
     * @param  string  $address
     * @return MenuData
     */
    public static function from(array $groups, array $forms, string $address): MenuData
    {
        $search = MenuItemData::action('search', __('core.http.menus.page_menu.search'), OpenSearchMenuActionData::from([]));

        return MenuData::forSubject(self::KEY, $address, [
            ...$groups,
            MenuGroupData::items('search', [$search]),
        ], $forms);
    }

    /**
     * The page object of the route the request is on; none for a route that draws no page.
     *
     * @return Option<PageObject>
     */
    private function openPage(): Option
    {
        $defaults = $this->request->route()->defaults;

        return Option::fromValue($defaults[RenderPageController::PAGE] ?? null)->map(self::pageOf(...));
    }

    /**
     * The page object of the class, made for the request.
     *
     * @param  class-string<PageObject>  $class
     * @return PageObject
     */
    private static function pageOf(string $class): PageObject
    {
        return $class::from([]);
    }
}
