<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shown while a link line waits for the owner to confirm the folder on the project page; it ends by itself once the
 * journal answers, and Esc stops the link.
 */
#[Pregenerated('resources/terminal/offline/link-waiting.json')]
final class LinkWaitingMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'link-waiting';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.link_waiting_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.journal}'),
            Menu::text([
                $this->text('confirm'),
                '{state.folder}',
            ]),
            Menu::spinner('waiting', $this->text('waiting')),
            Menu::keys([new Quit()]),
        ];
    }
}
