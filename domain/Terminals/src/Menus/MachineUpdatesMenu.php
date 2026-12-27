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
 * Chooses when the connected machine updates its worker.
 */
#[TerminalKey('machine-updates')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/machine-updates.json')]
final class MachineUpdatesMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return $this->text('updates');
    }

    #[Override]
    protected function textPrefix(): string
    {
        return 'terminals.machines.window';
    }

    #[Override]
    protected function sections(): array
    {
        $later = $this->item('later')->onSelect(MenuAction::goBack());
        $update = $this->item('update')->onSelect(MenuAction::item('keep_updates', ['answer' => 'install']));
        $always = $this->item('always')->onSelect(MenuAction::item('keep_updates', ['answer' => 'always']));

        return [
            Menu::header($this->title(), '{state.name}'),
            Menu::list('machine-update-actions', [$later, $update, $always]),
            Menu::choiceKeys(),
        ];
    }
}
