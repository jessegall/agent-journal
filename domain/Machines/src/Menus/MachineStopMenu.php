<?php

declare(strict_types=1);

namespace Domain\Machines\Menus;

use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The script stopped: what went wrong, what to do, and Try again where that can help.
 */
#[TerminalKey('machine-stop')]
#[Pregenerated('domain/Machines/resources/terminal/offline/machine-stop.json')]
final class MachineStopMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return '{state.title}';
    }

    #[Override]
    protected function sections(): array
    {
        $again = TerminalMenuItemData::of('retry', __('machines.retry'))
            ->onSelect(MenuAction::tryAgain())
            ->shownWith('retry');

        return [
            Menu::header($this->title(), __('machines.script_title')),
            Menu::notice(PageNoticeData::ofTerminal('{state.hint}'), MenuRole::Danger),
            Menu::list('machine-stop', [$again]),
            Menu::keys([MenuAction::choose(), MenuAction::cancel()]),
        ];
    }
}
