<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shown while a conversation continued in a terminal waits for the owner to allow the terminal on the project page; the
 * launcher fills in the project, the code and the address, and the screen ends by itself once the owner answers.
 */
#[Pregenerated('domain/Terminals/resources/terminal/continue/waiting-for-owner.json')]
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
        return 'terminals.menus.waiting_for_owner';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $allow = __('terminals.menus.waiting_for_owner.allow', ['code' => '{state.code}']);

        return [
            Menu::header($this->title(), '{state.project}'),
            Menu::lead([$allow, '{state.address}', $this->text('goes_on')]),
            Menu::workSince('waiting', $this->text('waiting'), '{state.started}'),
            Menu::keys([MenuAction::goBack()]),
        ];
    }
}
