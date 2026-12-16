<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * Shown while a transfer reads the folder's files to compare them with the journal's; it closes by itself once the
 * reading is done, and Esc stops it.
 */
#[Pregenerated('resources/terminal/transfer/comparing.json')]
final class TransferComparingMenu extends TransferWorkMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'comparing';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.transfer_comparing_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function workName(): string
    {
        return 'comparing';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function workText(): string
    {
        return $this->text('reading');
    }
}
