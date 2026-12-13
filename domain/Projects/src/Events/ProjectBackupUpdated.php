<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The test restore of a backup ended: it came back equal, or the backup keeps why it did not.
 */
final readonly class ProjectBackupUpdated implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $backupId) {}
}
