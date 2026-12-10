<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about a request to add a folder by its one-line script: every event of that subject implements it, so a
 * listener typed on it receives them all.
 *
 * @deprecated
 */
interface ProjectExportAttemptEvent extends Event
{
    public string $attemptId { get; }
}
