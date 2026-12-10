<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Contracts;

use App\Deprecated\States\Contracts\Events\Event;
use DateTimeImmutable;

/**
 * A fact about a project's exported folder: every event of that subject implements it, so a listener typed on it
 * receives them all.
 *
 * @deprecated
 */
interface ProjectFolderEvent extends Event
{
    public string $projectId { get; }

    public DateTimeImmutable $occurredAt { get; }
}
