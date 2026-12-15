<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command in a folder no journal is linked to: how to link it.
 */
#[Pregenerated('resources/terminal/offline/folder-not-connected.json')]
final class FolderNotConnectedMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'folder-not-connected';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.folder_not_connected_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.folder}'),
            Menu::text([
                __('core.terminal_menus.offline.folder_not_connected_menu.open_project'),
                __('core.terminal_menus.offline.folder_not_connected_menu.run_line'),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.folder_not_connected_menu.enter'),
                    'label' => __('core.terminal_menus.offline.folder_not_connected_menu.close'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.folder_not_connected_menu.escape'),
                    'label' => __('core.terminal_menus.offline.folder_not_connected_menu.quit'),
                ]),
            ]),
        ];
    }
}
