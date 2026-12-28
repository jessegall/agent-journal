<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project's link waits on a new one-time code.
 */
final readonly class ProjectLinkCreated implements ProjectCopyEvent, ProjectRecordEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
