<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * Shown while a transfer reads the folder's files to compare them with the journal's; it closes by itself once the
 * reading is done, and Esc stops it.
 */
#[TerminalKey('comparing')]
#[Pregenerated('domain/Projects/resources/terminal/transfer/comparing.json')]
final class TransferComparingMenu extends TransferWorkMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'projects.menus.transfer_comparing';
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
