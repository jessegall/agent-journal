<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shows what happens to the agents when the window closes or stops the worker.
 */
#[TerminalKey('machine-confirmation')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/machine-confirmation.json')]
final class MachineConfirmationMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return '{state.title}';
    }

    #[Override]
    protected function sections(): array
    {
        $cancel = TerminalMenuItemData::of('cancel', __('core.terminal_menus.actions.cancel'))
            ->onSelect(MenuAction::cancel());

        $accept = TerminalMenuItemData::of('accept', '{state.accept}')->onSelect(MenuAction::goOn());

        return [
            Menu::header($this->title(), '{state.name}'),
            Menu::note(['{state.consequence}']),
            Menu::list('machine-confirm-actions', [$cancel, $accept]),
            Menu::confirmKeys(),
        ];
    }
}
