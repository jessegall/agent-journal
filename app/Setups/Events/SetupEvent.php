<?php

declare(strict_types=1);

namespace App\Setups\Events;

use App\Setups\SetupEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about an owner's run of a setup: every event of that subject implements it, so a listener typed on it receives
 * them all.
 */
interface SetupEvent extends Event, SetupEntity
{
    public string $runId { get; }
}
