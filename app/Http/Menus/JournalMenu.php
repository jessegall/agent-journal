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
 * The menu under the name of the journal: its settings and users, how it looks in this browser, the help, and
 * signing out.
 */
final readonly class JournalMenu
{
    public const string KEY = 'journal';

    /**
     * The subject: the installation the menu is about.
     */
    public const string SUBJECT = 'installation';

    /**
     * The menu, with the pages it leads to, the address of the help and the one signing out posts to.
     *
     * @param  list<PageActionData>  $pages
     * @param  string  $helpHref
     * @param  string  $signOutHref
     * @return MenuData
     */
    public static function of(array $pages, string $helpHref, string $signOutHref): MenuData
    {
        $help = PageActionData::visit(__('core.app_context.journal_menu.help'), $helpHref);
        $signOut = PageActionData::post(__('core.app_context.journal_menu.sign_out'), $signOutHref);

        return MenuData::forSubject(self::KEY, self::SUBJECT, [
            MenuGroupData::ofActions('pages', $pages),
            MenuGroupData::items('browser', [
                self::appearanceItem(),
                MenuItemData::action(
                    'full-screen',
                    __('core.app_context.journal_menu.full_screen'),
                    FullScreenMenuActionData::from(),
                    Icon::Wide,
                ),
                MenuItemData::action(
                    'keyboard-help',
                    __('core.app_context.journal_menu.keyboard_help'),
                    KeyboardHelpMenuActionData::from(),
                    Icon::Keyboard,
                )
                    ->withShortcut('?'),
                MenuItemData::action(
                    'help',
                    $help->label,
                    PageMenuActionData::from(['page' => $help]),
                    Icon::Help,
                ),
            ]),
            MenuGroupData::items('viewer', [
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
     * The item that opens the colour schemes to choose from.
     */
    private static function appearanceItem(): MenuItemData
    {
        return MenuItemData::options('appearance', __('core.app_context.journal_menu.appearance'), [
            self::schemeItem('system', __('core.app_context.journal_menu.system'), Icon::Monitor),
            self::schemeItem('light', __('core.app_context.journal_menu.light'), Icon::Sun),
            self::schemeItem('dark', __('core.app_context.journal_menu.dark'), Icon::Moon),
        ], Icon::Appearance);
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
