<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\CodeTheme;
use App\Enums\Icon;
use App\Http\Menus\Actions\CodeThemeMenuActionData;
use App\Http\Menus\Data\MenuItemData;

/**
 * The item of a menu that opens the themes of all code to choose from.
 */
final readonly class CodeThemeOptions
{
    /**
     * The item with every theme behind it.
     */
    public static function item(Icon $icon): MenuItemData
    {
        $themes = array_map(self::themeItem(...), CodeTheme::choices());

        return MenuItemData::options('code-colors', __('core.http.menus.code_block_menu.colors'), $themes, $icon);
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
