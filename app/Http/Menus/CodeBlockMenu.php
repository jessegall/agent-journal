<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;

/**
 * The menu of one code block in a text, sent with the block: Copy code with the code exactly as it stands,
 * and the theme of all code.
 */
#[ContextMenu(self::KEY)]
final readonly class CodeBlockMenu
{
    public const string KEY = 'code';

    /**
     * The menu of the code block the subject names, holding the code.
     */
    public static function forText(string $subject, string $code): MenuData
    {
        $copy = MenuItemData::action(
            'copy-code',
            __('core.http.menus.code_block_menu.copy'),
            CopyTextMenuActionData::from(['text' => $code]),
            Icon::Copy,
        );

        return MenuData::forSubject(self::KEY, $subject, [
            MenuGroupData::items('clipboard', [$copy]),
            MenuGroupData::items('look', [CodeThemeOptions::item(Icon::Appearance)]),
        ]);
    }
}
