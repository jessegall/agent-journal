<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A backup of the project's files was started.
 */
final readonly class ProjectBackupCreated implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $backupId) {}
}
