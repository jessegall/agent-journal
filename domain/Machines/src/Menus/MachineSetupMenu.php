<?php

declare(strict_types=1);

namespace Domain\Machines\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The name of the machine and what it allows, each filled in with the value proposed.
 */
#[TerminalKey('machine-setup')]
#[Pregenerated('domain/Machines/resources/terminal/offline/machine-setup.json')]
final class MachineSetupMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return __('machines.script_title');
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.line}'),
            Menu::stateField('name', __('machines.script_name')),
            Menu::stateField('places', __('machines.script_places')),
            Menu::stateField('memory', __('machines.script_memory')),
            Menu::stateField('disk', __('machines.script_disk')),
            Menu::button('continue', __('machines.script_continue')),
            Menu::formKeys(),
        ];
    }
}
