<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Contracts;

use App\Deprecated\States\Contracts\Events\Event;
use DateTimeImmutable;

/**
 * A fact about a folder linked from another machine: every event of that subject implements it, so a listener typed
 * on it receives them all.
 *
 * @deprecated
 */
interface HostMachineFolderEvent extends Event
{
    public string $folderId { get; }

    public string $projectId { get; }

    public DateTimeImmutable $occurredAt { get; }
}
