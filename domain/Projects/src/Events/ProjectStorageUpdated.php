<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A folder or volume of a project moved, or an inspection found how it stands.
 */
readonly class ProjectStorageUpdated implements ProjectRecordEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
