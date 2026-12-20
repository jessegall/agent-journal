<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The driver's earlier sessions of a folder on this machine, newest first, to choose the one a new chat carries on; the
 * launcher fills in the project and a row for each session.
 */
#[TerminalKey('driver-sessions')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/driver-sessions.json')]
final class DriverSessionsMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'terminals.menus.driver_sessions';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::repeatedList('sessions', 'sessions', $this->sessionItem()),
            Menu::note([$this->text('hint')]),
            Menu::choiceKeys(),
        ];
    }

    /**
     * The row of one session: its title, its last prompt below it, and when it last changed at its right edge.
     */
    private function sessionItem(): TerminalMenuItemData
    {
        $changed = __('terminals.menus.driver_sessions.changed', ['time' => '{row.changed}']);

        return TerminalMenuItemData::of('{row.key}', '{row.title}')->withLine('{row.prompt}')->withDetail($changed);
    }
}
