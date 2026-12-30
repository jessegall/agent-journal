<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\CodeTheme;
use App\Enums\Icon;
use App\Http\Menus\Actions\CodeThemeMenuActionData;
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

        $theme = MenuItemData::options(
            'code-colors',
            __('core.http.menus.code_block_menu.colors'),
            array_map(self::themeItem(...), CodeTheme::choices()),
            Icon::Appearance,
        );

        return MenuData::forSubject(self::KEY, $subject, [
            MenuGroupData::items('clipboard', [$copy]),
            MenuGroupData::items('look', [$theme]),
        ]);
    }

    /**
     * The item that chooses one theme.
     */
    private static function themeItem(SettingChoiceData $choice): MenuItemData
    {
        return MenuItemData::action(
            "code-theme-{$choice->value}",
            $choice->label,
            CodeThemeMenuActionData::from(['theme' => $choice->value]),
        );
    }
}
