<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about an owner's run of a setup: every event of that subject implements it, so a listener typed on it receives
 * them all.
 *
 * @deprecated
 */
interface SetupEvent extends Event
{
    public string $runId { get; }
}
