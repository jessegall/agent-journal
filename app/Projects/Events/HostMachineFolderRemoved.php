<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Projects\Contracts\HostMachineFolderEvent;
use DateTimeImmutable;

/**
 * The owner disconnected a project whose folder is on another machine: the folder stays there, the journal no longer
 * lists it.
 *
 * @deprecated
 */
final readonly class HostMachineFolderRemoved implements ConnectionEvent, HostMachineFolderEvent
{
    public function __construct(
        public string $folderId,
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
