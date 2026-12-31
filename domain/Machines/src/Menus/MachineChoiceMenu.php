<?php

declare(strict_types=1);

namespace Domain\Machines\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A yes or no of the meeting, with No first, as Enter gives.
 */
#[TerminalKey('machine-choice')]
#[Pregenerated('domain/Machines/resources/terminal/offline/machine-choice.json')]
final class MachineChoiceMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return __('machines.script_title');
    }

    #[Override]
    protected function sections(): array
    {
        $no = TerminalMenuItemData::of('no', __('machines.script_no'))
            ->onSelect(MenuAction::setValue('answer', 'n'));

        $yes = TerminalMenuItemData::of('yes', __('machines.script_yes'))
            ->onSelect(MenuAction::setValue('answer', 'y'));

        return [
            Menu::header($this->title(), '{state.question}'),
            Menu::list('machine-choice', [$no, $yes]),
            Menu::choiceKeys(),
        ];
    }
}
