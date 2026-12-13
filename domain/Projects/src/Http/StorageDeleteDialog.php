<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that lists what would be lost with a copy or volume before it is deleted, and the Delete that opens it.
 */
final readonly class StorageDeleteDialog extends ProjectPageDialog
{
    protected const string NAME = 'projects.delete.';

    protected const string COMPONENT = 'components/deletion/DeleteDialog';

    protected const string VALUE = 'recordId';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(): string
    {
        return __('projects.storage_delete_dialog.delete');
    }
}
