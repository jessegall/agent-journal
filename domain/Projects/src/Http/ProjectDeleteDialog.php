<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\DeletionData;
use App\Http\Data\PageDialogData;
use Override;

/**
 * The dialog that lists the agents that work in a project and what would be lost with it, and the Delete that opens it.
 */
final readonly class ProjectDeleteDialog extends ProjectPageDialog
{
    protected const string NAME = 'projects.delete_project.';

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
        return __('core.page_action.delete');
    }
}
