<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shown while a link line waits for the owner to confirm the folder on the project page; it ends by itself once the
 * journal answers, and Esc stops the link.
 */
#[Pregenerated('resources/terminal/offline/link-confirm.json')]
final class LinkConfirmMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'link-confirm';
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
        return 'core.terminal_menus.offline.link_confirm_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.journal}'),
            Menu::text([$this->text('question')]),
            Menu::strong('{state.folder}'),
            Menu::note([$this->text('after')]),
            Menu::keys([new GoOn(), new Cancel()]),
        ];
    }
}
