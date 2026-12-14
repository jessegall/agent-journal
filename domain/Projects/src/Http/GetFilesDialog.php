<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that gets the journal's files onto the linked machine: the command to run there, and the files it would get.
 */
final readonly class GetFilesDialog extends ProjectPageDialog
{
    protected const string NAME = 'projects.transfer.';

    protected const string COMPONENT = 'components/transfer/TransferDialog';

    protected const string VALUE = 'direction';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(): string
    {
        return __('projects.get_files_dialog.open');
    }
}
