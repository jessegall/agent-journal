<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that sends the linked machine's files to the journal: the command to run there, and the files it would send.
 */
final readonly class SendFilesDialog extends ProjectPageDialog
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
        return __('projects.send_files_dialog.open');
    }
}
