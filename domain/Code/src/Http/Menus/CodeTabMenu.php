<?php

declare(strict_types=1);

namespace Domain\Code\Http\Menus;

use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Code\Enums\CodeTabChoice;
use Domain\Code\Http\Menus\Actions\CodeTabMenuActionData;

/**
 * The menu of an open file's tab. The editor holds its tabs in the browser, so it leaves out what does nothing there.
 */
final readonly class CodeTabMenu
{
    public const string KEY = 'code.tab';

    /**
     * Every choice, the closing ones first.
     */
    public static function everyChoice(): MenuData
    {
        $closing = [
            self::itemOf(CodeTabChoice::Close, __('code.frontend.tabs.close'))->withShortcut('Delete'),
            self::itemOf(CodeTabChoice::CloseOthers, __('code.frontend.tabs.close_others')),
            self::itemOf(CodeTabChoice::CloseLeft, __('code.frontend.tabs.close_left')),
            self::itemOf(CodeTabChoice::CloseRight, __('code.frontend.tabs.close_right')),
            self::itemOf(CodeTabChoice::CloseAll, __('code.frontend.tabs.close_all')),
        ];

        $file = [
            self::itemOf(CodeTabChoice::CopyPath, __('code.frontend.tabs.copy_path')),
            self::itemOf(CodeTabChoice::ShowInFiles, __('code.frontend.tabs.show_in_files')),
        ];

        return MenuData::forSubject(self::KEY, self::KEY, [
            MenuGroupData::items('close', $closing),
            MenuGroupData::items('file', $file),
        ]);
    }

    /**
     * The item of one choice.
     */
    private static function itemOf(CodeTabChoice $choice, string $label): MenuItemData
    {
        return MenuItemData::action($choice->value, $label, CodeTabMenuActionData::from(['choice' => $choice]));
    }
}
