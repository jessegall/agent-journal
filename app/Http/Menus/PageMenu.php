<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageMenuData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * The menu of a list page itself, sent with its frame: the page's leading action with its options, its other actions and
 * those of its menu, with the forms they open.
 */
final readonly class PageMenu implements ContextMenu
{
    public const string KEY = 'page';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * The menu of the page at the address; none for a page without actions.
     *
     * @param  string  $address
     * @param  PageActionSetData  $actions
     * @param  list<CreationFormData>  $forms
     * @return Option<MenuData>
     */
    public static function ofActions(string $address, PageActionSetData $actions, array $forms): Option
    {
        $groups = [
            MenuGroupData::ofActions('primary', self::primaryOf($actions)),
            MenuGroupData::ofActions('secondary', $actions->secondary),
            MenuGroupData::ofActions('menu', self::menuActionsOf($actions)),
        ];

        $hasItems = array_any($groups, static fn (MenuGroupData $group): bool => $group->items !== []);

        if (! $hasItems) {
            return None::create();
        }

        return new Some(MenuData::forSubject(self::KEY, $address, $groups, $forms));
    }

    /**
     * The page's leading action and the options behind its caret.
     *
     * @param  PageActionSetData  $actions
     * @return list<PageActionData>
     */
    private static function primaryOf(PageActionSetData $actions): array
    {
        if ($actions->primary instanceof Optional) {
            return [];
        }

        return [
            $actions->primary,
            ...$actions->primary->options,
        ];
    }

    /**
     * The actions of the page's menu behind its ellipsis.
     *
     * @param  PageActionSetData  $actions
     * @return list<PageActionData>
     */
    private static function menuActionsOf(PageActionSetData $actions): array
    {
        if ($actions->menu instanceof PageMenuData) {
            return $actions->menu->actions;
        }

        return [];
    }
}
