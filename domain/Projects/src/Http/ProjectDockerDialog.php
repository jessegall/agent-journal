<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that shows the project's own Docker and turns it on or off.
 */
final readonly class ProjectDockerDialog extends ProjectComponentDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function namePrefix(): string
    {
        return 'projects.docker.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function component(): string
    {
        return 'components/docker/ProjectDockerDialog';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'projectId';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return __('projects.docker.title');
    }
}
