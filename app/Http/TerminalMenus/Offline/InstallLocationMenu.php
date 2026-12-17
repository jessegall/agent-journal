<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer's screen for where the journal goes: its folder and its web address, filled in by the installer.
 */
#[Pregenerated('installer/menus/install-location.json')]
final class InstallLocationMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-location';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.install_location_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_location_menu.line')),
            Menu::boxedNote(['{state.reach_note}']),
            Menu::stateField('folder', __('core.terminal_menus.offline.install_location_menu.folder')),
            Menu::stateField('address', __('core.terminal_menus.offline.install_location_menu.address')),
            Menu::stateField('name', __('core.terminal_menus.offline.install_location_menu.name')),
            Menu::keys([new Next(), new GoOn(), new GoBack()]),
        ];
    }
}
