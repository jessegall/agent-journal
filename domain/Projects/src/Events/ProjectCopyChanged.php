<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project's preparation command or list of ignored files changed.
 */
final readonly class ProjectCopyChanged implements ProjectCopyEvent, ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
