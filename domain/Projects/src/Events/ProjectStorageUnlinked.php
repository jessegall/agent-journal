<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A folder of a project is being unlinked: no new work uses it, and the journal's access to it ends.
 */
final readonly class ProjectStorageUnlinked implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
