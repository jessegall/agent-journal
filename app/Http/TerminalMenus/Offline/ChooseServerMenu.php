<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\ChooseServer;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The journal command in a folder linked to more than one journal: which one to start; the journal command fills in the
 * project's name and a row for each linked journal.
 */
#[Pregenerated('resources/terminal/offline/choose-server.json')]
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
        return __('core.terminal_menus.offline.choose_server_menu.title');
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
            Menu::keys([new Move(), new Choose(), new Quit()]),
        ];
    }

    /**
     * The row of one linked journal, which chooses it.
     */
    private function serverItem(): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress('{row.name}', '{row.name}', Icon::Terminal)->onSelect(new ChooseServer('{row.name}'));
    }
}
