<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project was linked to a folder on the user's machine.
 */
readonly class ProjectLinkUpdated implements ProjectCopyEvent, ProjectRecordEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
