<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The first screen of a machine that connects: what agents may do there, and the name the machine gets.
 */
#[TerminalKey('machine-connect')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/machine-connect.json')]
final class MachineConnectMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return __('terminals.machines.connect_title');
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('terminals.machines.consent')),
            Menu::stateField('name', __('terminals.machines.enter_name')),
            Menu::button('connect', __('terminals.machines.connect')),
            Menu::confirmKeys(),
        ];
    }
}
