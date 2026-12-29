<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Machines\Models\Machine;

/**
 * A machine came online, went offline or was refused.
 */
#[PlacedIn(Machine::class, 'machineId')]
interface MachinePresenceEvent extends BusMessage
{
    /**
     * The machine or the line it is about.
     */
    public string $machineId { get; }
}
