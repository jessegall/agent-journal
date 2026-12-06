<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Projects\ProjectEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about a request to add a folder by its one-line script: every event of that subject implements it, so a
 * listener typed on it receives them all.
 */
interface ProjectExportAttemptEvent extends Event, ProjectEntity
{
    public string $attemptId { get; }
}
