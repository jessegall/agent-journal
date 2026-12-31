<?php

declare(strict_types=1);

namespace Domain\Machines\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The machine is connected.
 */
#[TerminalKey('machine-connected')]
#[Pregenerated('domain/Machines/resources/terminal/offline/machine-connected.json')]
final class MachineConnectedMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return __('machines.script_connected');
    }

    #[Override]
    protected function sections(): array
    {
        return [Menu::doneHeader($this->title(), '{state.line}'), Menu::closeKeys()];
    }
}
