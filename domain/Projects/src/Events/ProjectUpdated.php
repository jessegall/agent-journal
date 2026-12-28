<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project changed.
 */
readonly class ProjectUpdated implements ProjectRecordEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
