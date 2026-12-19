<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command in a folder linked to more than one journal: which one to start; the journal command fills in the
 * project's name and a row for each linked journal.
 */
#[Pregenerated('domain/Projects/resources/terminal/offline/choose-server.json')]
final class ChooseServerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'choose-server';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.menus.choose_server.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::repeatedList('servers', 'servers', $this->serverItem()),
            Menu::keys([MenuAction::move(), MenuAction::choose(), MenuAction::quit()]),
        ];
    }

    /**
     * The row of one linked journal, which chooses it.
     */
    private function serverItem(): TerminalMenuItemData
    {
        $choice = MenuAction::item('choose_server', ['server' => '{row.name}']);

        return TerminalMenuItemData::of('{row.name}', '{row.name}')->onSelect($choice);
    }
}
