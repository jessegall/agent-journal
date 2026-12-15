<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The details of an install step that stopped: the last lines it printed, filled in by the installer.
 */
#[Pregenerated('installer/menus/install-details.json')]
final class InstallDetailsMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-details';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return '{state.failed_title}';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_details_menu.line')),
            Menu::text(['{state.details}']),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_details_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_details_menu.back'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_details_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_details_menu.back'),
                ]),
            ]),
        ];
    }
}
