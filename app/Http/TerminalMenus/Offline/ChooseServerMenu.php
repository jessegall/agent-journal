<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command in a folder linked to more than one journal: which one to start; the journal command fills in the
 * project's name and a row for each linked journal.
 */
#[Pregenerated('resources/terminal/offline/choose-server.json')]
final class ChooseServerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'choose-server';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.choose_server_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::list('servers', []),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.choose_server_menu.move_keys'),
                    'label' => __('core.terminal_menus.offline.choose_server_menu.move'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.choose_server_menu.enter'),
                    'label' => __('core.terminal_menus.offline.choose_server_menu.choose'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.choose_server_menu.escape'),
                    'label' => __('core.terminal_menus.offline.choose_server_menu.quit'),
                ]),
            ]),
        ];
    }
}
