<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Projects\Contracts\HostMachineFolderEvent;
use DateTimeImmutable;

/**
 * The owner disconnected a project whose folder is on another computer: the folder stays there, the journal no longer
 * lists it.
 */
final readonly class HostMachineFolderRemoved implements ConnectionEvent, HostMachineFolderEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $folderId,
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
