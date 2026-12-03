<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A fact about one delegated job: every event of that subject implements it, so a listener typed on it receives them
 * all.
 */
interface SubagentJobEvent extends Event
{
    public string $jobId { get; }
}
