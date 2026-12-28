<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * A change of how the agent of a run stands: its run starts or ends, a turn in it does, or its terminal has other files
 * than the journal.
 */
#[PlacedIn]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface DriverRunStateEvent extends BusMessage
{
    public string $runId { get; }

    public string $actorId { get; }

    public string $subject { get; }
}
