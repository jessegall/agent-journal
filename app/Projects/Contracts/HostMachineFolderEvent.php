<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\ProjectEntity;
use App\States\Contracts\Events\Event;
use DateTimeImmutable;

/**
 * A fact about a folder linked from another machine: every event of that subject implements it, so a listener typed
 * on it receives them all.
 */
interface HostMachineFolderEvent extends Event, ProjectEntity
{
    public string $folderId { get; }

    public string $projectId { get; }

    public DateTimeImmutable $occurredAt { get; }
}
