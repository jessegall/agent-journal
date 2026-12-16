<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shown while a transfer moves the chosen files; it closes by itself once they are moved, and Esc stops it.
 */
#[Pregenerated('resources/terminal/transfer/moving.json')]
final class TransferMovingMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'moving';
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
        return 'core.terminal_menus.offline.transfer_moving_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title()),
            Menu::work('moving', $this->text('line'), '', '', '{state.started}'),
            Menu::keys([new GoBack()]),
        ];
    }
}
