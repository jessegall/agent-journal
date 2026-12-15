<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer's welcome: what is installed and where it runs.
 */
#[Pregenerated('installer/menus/install.json')]
final class InstallMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::mark(),
            Menu::header($this->title()),
            Menu::greeting([
                __('core.terminal_menus.offline.install_menu.where'),
                __('core.terminal_menus.offline.install_menu.browser'),
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_menu.start'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_menu.quit'),
                ]),
            ]),
        ];
    }
}
