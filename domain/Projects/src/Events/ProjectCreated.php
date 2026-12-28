<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project was created.
 */
final readonly class ProjectCreated implements ProjectRecordEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
