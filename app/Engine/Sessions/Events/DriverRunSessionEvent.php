<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * A change of the session of a run, whatever its turns do: it starts or ends, or its terminal has other files than the
 * journal.
 */
#[PlacedIn]
interface DriverRunSessionEvent extends BusMessage
{
    public string $runId { get; }

    public string $actorId { get; }

    public string $subject { get; }
}
