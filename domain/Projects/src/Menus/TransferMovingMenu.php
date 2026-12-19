<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * Shown while a transfer moves the chosen files; it closes by itself once they are moved, and Esc stops it.
 */
#[Pregenerated('domain/Projects/resources/terminal/transfer/moving.json')]
final class TransferMovingMenu extends TransferWorkMenu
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
    protected function textPrefix(): string
    {
        return 'projects.menus.transfer_moving';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function workName(): string
    {
        return 'moving';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function workText(): string
    {
        return $this->text('line');
    }
}
