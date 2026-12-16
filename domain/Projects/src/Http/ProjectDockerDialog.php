<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that shows the project's own Docker and turns it on or off.
 */
final readonly class ProjectDockerDialog extends ProjectPageDialog
{
    protected const string NAME = 'projects.docker.';

    protected const string COMPONENT = 'components/docker/ProjectDockerDialog';

    protected const string VALUE = 'projectId';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return __('projects.docker.title');
    }
}
