<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * An event of an agent's driver run, such as a hook call or the run's end.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface DriverRunEvent extends BusMessage
{
    public string $actorId { get; }
}
