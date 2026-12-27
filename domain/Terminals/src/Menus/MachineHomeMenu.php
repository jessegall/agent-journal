<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Opens a connected machine from a folder without a linked project.
 */
#[TerminalKey('machine-home')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/machine-home.json')]
final class MachineHomeMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    #[Override]
    protected function textPrefix(): string
    {
        return 'terminals.machines.window';
    }

    #[Override]
    protected function sections(): array
    {
        $open = $this->item('open')->onSelect(MenuAction::item('machine_open'));
        $stop = $this->item('stop')->onSelect(MenuAction::item('machine_stop_confirm'))->shownWith('worker');
        $quit = $this->item('quit')->onSelect(MenuAction::goBack());

        return [
            Menu::header($this->title(), $this->text('home_line')),
            Menu::note(['{state.summary}']),
            Menu::list('machine-home-actions', [$open, $stop, $quit]),
            Menu::choiceKeys(),
        ];
    }
}
