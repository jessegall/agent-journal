<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that lists the agents that work in a project and what would be lost with it, and the Delete that opens it.
 */
final readonly class ProjectDeleteDialog extends ProjectDeletionDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function namePrefix(): string
    {
        return 'projects.delete_project.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return __('core.page_action.delete');
    }
}
