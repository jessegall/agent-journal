<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\Projects\Contracts\HostMachineFolderEvent;
use DateTimeImmutable;
use App\Deprecated\Projects\Events\ConnectionEvent;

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
