<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A backup of the project's files was written, encrypted, with its key kept elsewhere.
 */
final readonly class ProjectBackupConfirmed implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $backupId) {}
}
