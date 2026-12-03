<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Projects\Contracts\HostMachineFolderEvent;
use DateTimeImmutable;

/**
 * A folder on another computer was linked to the journal as a project.
 */
final readonly class HostMachineFolderConnected implements ConnectionEvent, HostMachineFolderEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $folderId,
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
