<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;

/**
 * An event of an agent's driver run, such as a hook call or the run's end.
 */
#[RecordScoped]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface DriverRunEvent extends BusMessage
{
    public string $actorId { get; }
}
