<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\DeletionData;
use App\Http\Data\PageDialogData;
use Override;

/**
 * The dialog that lists what would be lost with a copy or volume before it is deleted, and the Delete that opens it.
 */
final readonly class StorageDeleteDialog extends ProjectPageDialog
{
    protected const string NAME = 'projects.delete.';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function of(string $recordId): PageDialogData
    {
        return DeletionData::pageDialog(self::NAME.$recordId, $recordId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(): string
    {
        return __('projects.storage_delete_dialog.delete');
    }
}
