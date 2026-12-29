<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Machines\Models\Machine;

/**
 * A machine changed its room, limits or what it allows.
 */
#[PlacedIn(Machine::class, 'machineId')]
interface MachineRoomEvent extends BusMessage
{
    /**
     * The machine or the line it is about.
     */
    public string $machineId { get; }
}
