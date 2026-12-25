<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Enums\Icon;
use App\Http\Dto\OwnerGroup;
use App\Http\Menus\Actions\FoldGroupsMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;

/**
 * The menu of a group on a list page, sent with the group: where its chat and its agent open, then folding and unfolding
 * every group of the list.
 */
#[ContextMenu(self::KEY)]
final readonly class ListGroupMenu
{
    public const string KEY = 'list-group';

    /**
     * The menu of the group with the key.
     */
    public static function ofGroup(string $key, OwnerGroup $group): MenuData
    {
        $folding = [
            self::folding('fold', __('core.list.owner_groups.fold_all'), Icon::Fold, false),
            self::folding('unfold', __('core.list.owner_groups.unfold_all'), Icon::Unfold, true),
        ];

        return MenuData::forSubject(self::KEY, $key, [
            MenuGroupData::ofActions('open', $group->actions),
            MenuGroupData::items('folding', $folding),
        ]);
    }

    /**
     * The item that opens or folds every group.
     */
    private static function folding(string $key, string $label, Icon $icon, bool $isOpen): MenuItemData
    {
        return MenuItemData::action($key, $label, FoldGroupsMenuActionData::from(['isOpen' => $isOpen]), $icon);
    }
}
