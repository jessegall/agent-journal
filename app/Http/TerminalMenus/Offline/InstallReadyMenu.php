<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer's last screen: where the journal answers and where it was installed, with O to open its setup page.
 */
#[Pregenerated('installer/menus/install-ready.json')]
final class InstallReadyMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-ready';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_ready_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_ready_menu.line')),
            Menu::text([
                __('core.terminal_menus.offline.install_ready_menu.open_it'),
                '{state.setup_address}',
                '{state.reach}',
                '{state.installed_in}',
            ]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_ready_menu.open_key'),
                    'label' => __('core.terminal_menus.offline.install_ready_menu.open'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_ready_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_ready_menu.close'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_ready_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_ready_menu.quit'),
                ]),
            ]),
        ];
    }
}
