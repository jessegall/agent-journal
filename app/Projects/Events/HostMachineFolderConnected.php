<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Projects\Contracts\HostMachineFolderEvent;
use DateTimeImmutable;

/**
 * A folder on another machine was linked to the journal as a project.
 *
 * @deprecated
 */
final readonly class HostMachineFolderConnected implements ConnectionEvent, HostMachineFolderEvent
{
    public function __construct(
        public string $folderId,
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
