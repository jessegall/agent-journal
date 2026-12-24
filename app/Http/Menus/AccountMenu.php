<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\AppearanceMenuActionData;
use App\Http\Menus\Actions\FullScreenMenuActionData;
use App\Http\Menus\Actions\KeyboardHelpMenuActionData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;

/**
 * The menu of the signed-in user: the colour scheme, full screen, the keyboard help and sign out.
 */
final readonly class AccountMenu
{
    /**
     * The key.
     */
    public const string KEY = 'account';

    /**
     * The subject: the signed-in user the menu is about.
     */
    public const string SUBJECT = 'signed-in';

    /**
     * The menu, with the address signing out posts to.
     */
    public static function of(string $signOutHref): MenuData
    {
        $signOut = PageActionData::post(__('core.app_context.account_menu.of.sign_out'), $signOutHref);

        return MenuData::forSubject(self::KEY, self::SUBJECT, [
            MenuGroupData::items('scheme', [
                self::schemeItem('system', __('core.app_context.account_menu.of.system'), Icon::Monitor),
                self::schemeItem('light', __('core.app_context.account_menu.of.light'), Icon::Sun),
                self::schemeItem('dark', __('core.app_context.account_menu.of.dark'), Icon::Moon),
            ]),
            MenuGroupData::items('browser', [
                MenuItemData::action(
                    'full-screen',
                    __('core.app_context.account_menu.of.full_screen'),
                    FullScreenMenuActionData::from(),
                    Icon::Wide,
                ),
                MenuItemData::action(
                    'keyboard-help',
                    __('core.app_context.account_menu.of.keyboard_help'),
                    KeyboardHelpMenuActionData::from(),
                    Icon::Keyboard,
                )
                    ->withShortcut('?'),
            ]),
            MenuGroupData::items('sign-out', [
                MenuItemData::action(
                    'sign-out',
                    $signOut->label,
                    PageMenuActionData::from(['page' => $signOut]),
                    Icon::SignOut,
                ),
            ]),
        ]);
    }

    /**
     * The item that chooses one colour scheme.
     */
    private static function schemeItem(string $scheme, string $label, Icon $icon): MenuItemData
    {
        return MenuItemData::action(
            "scheme-{$scheme}",
            $label,
            AppearanceMenuActionData::from(['scheme' => $scheme]),
            $icon,
        );
    }
}
