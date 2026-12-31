<?php

declare(strict_types=1);

namespace Domain\Machines\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The script of a machine working: its steps, the step in hand with its percentage, and the words to compare.
 */
#[TerminalKey('machine-install')]
#[Pregenerated('domain/Machines/resources/terminal/offline/machine-install.json')]
final class MachineInstallMenu extends TerminalMenu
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
            Menu::steps('steps', [
                Menu::step(__('machines.script_step_ready'), '{state.step_ready}'),
                Menu::step(__('machines.script_step_program'), '{state.step_program}'),
                Menu::step(__('machines.script_step_check'), '{state.step_check}'),
                Menu::step(__('machines.script_step_connect'), '{state.step_connect}'),
            ]),
            Menu::space(),
            Menu::work(
                'current',
                '{state.current}',
                '{state.done}',
                '{state.total}',
                '{state.started}',
            ),
            Menu::space(),
            Menu::strong('{state.words}'),
            Menu::note(['{state.note}']),
            Menu::keys([MenuAction::quit()]),
        ];
    }
}
