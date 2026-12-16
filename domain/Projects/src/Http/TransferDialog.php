<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Domain\Projects\Enums\TransferDirection;
use Override;

/**
 * The dialog that moves files between the linked machine and the journal in the direction it opens for: the command to
 * run there, and the files it would move.
 */
final readonly class TransferDialog extends ProjectPageDialog
{
    /**
     * The name.
     */
    protected const string NAME = 'projects.transfer.';

    /**
     * The component.
     */
    protected const string COMPONENT = 'components/transfer/TransferDialog';

    /**
     * The value.
     */
    protected const string VALUE = 'direction';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return TransferDirection::from($recordId)->dialogLabel();
    }
}
