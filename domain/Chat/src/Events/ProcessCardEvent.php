<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about how a run shows in the conversation it started from: every event of that subject implements it, so a
 * listener typed on it receives them all.
 */
interface ProcessCardEvent extends Event
{
    public string $runId { get; }
}
