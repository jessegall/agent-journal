<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer asking before a step that needs the user's password, with Back first.
 */
#[Pregenerated('installer/menus/install-permission.json')]
final class InstallPermissionMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-permission';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_permission_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_permission_menu.line')),
            Menu::text(['{state.permission_step}', __('core.terminal_menus.offline.install_permission_menu.password')]),
            Menu::list('permission', [
                ListPageItemData::of('back', __('core.terminal_menus.offline.install_permission_menu.back'), Icon::Terminal, ''),
                ListPageItemData::of('continue', __('core.terminal_menus.offline.install_permission_menu.continue'), Icon::Terminal, ''),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_permission_menu.move_keys'),
                    'label' => __('core.terminal_menus.offline.install_permission_menu.move'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_permission_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_permission_menu.choose'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_permission_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_permission_menu.back_key'),
                ]),
            ]),
        ];
    }
}
