<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Domain\Projects\Enums\TransferDirection;
use Override;

/**
 * The dialog that moves files between the linked machine and the journal in the direction it opens for: the command to
 * run there, and the files it would move.
 */
final readonly class TransferDialog extends ProjectComponentDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function namePrefix(): string
    {
        return 'projects.transfer.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function component(): string
    {
        return 'components/transfer/TransferDialog';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'direction';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return TransferDirection::from($recordId)->dialogLabel();
    }
}
