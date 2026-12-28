<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * A change of a run that shows on the agent's bar, menu or chat: it starts, ends or is stopped, a turn starts or ends,
 * or its use of context changes; not each tool it uses.
 */
#[PlacedIn]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface DriverRunShownEvent extends BusMessage
{
    public string $runId { get; }

    public string $actorId { get; }

    public string $subject { get; }
}
