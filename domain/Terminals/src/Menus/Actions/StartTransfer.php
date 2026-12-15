<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus\Actions;

use App\Http\TerminalMenus\Actions\ItemAction;
use Override;

/**
 * Starts a transfer of the project's files in one direction: send or get.
 */
final readonly class StartTransfer extends ItemAction
{
    /**
     * @param  string  $direction  Send to the journal, or get from it.
     */
    public function __construct(private string $direction) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return 'start_transfer';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): array
    {
        return [
            'direction' => $this->direction,
        ];
    }
}
