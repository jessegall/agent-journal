<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\ProjectEntity;
use App\States\Contracts\Events\Event;
use DateTimeImmutable;

/**
 * A fact about a project's exported folder: every event of that subject implements it, so a listener typed on it
 * receives them all.
 */
interface ProjectFolderEvent extends Event, ProjectEntity
{
    public string $projectId { get; }

    public DateTimeImmutable $occurredAt { get; }
}
