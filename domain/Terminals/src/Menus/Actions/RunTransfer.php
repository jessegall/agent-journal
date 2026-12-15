<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\ItemAction;
use Override;

/**
 * Moves the chosen files of a transfer, after asking on this machine.
 */
final readonly class RunTransfer extends ItemAction
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'run_transfer';
    }
}
