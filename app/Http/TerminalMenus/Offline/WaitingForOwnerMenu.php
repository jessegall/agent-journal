<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shown while a conversation continued in a terminal waits for the owner to allow the terminal on the project page; the
 * launcher fills in the project, the code and the address, and the screen ends by itself once the owner answers.
 */
#[Pregenerated('resources/terminal/continue/waiting-for-owner.json')]
final class WaitingForOwnerMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'waiting-for-owner';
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
        return 'core.terminal_menus.offline.waiting_for_owner_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $allow = __('core.terminal_menus.offline.waiting_for_owner_menu.allow', ['code' => '{state.code}']);

        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::text([
                $allow,
                '{state.address}',
                $this->text('goes_on'),
            ]),
            Menu::spinner('waiting', $this->text('waiting')),
            Menu::keys([new GoBack()]),
        ];
    }
}
