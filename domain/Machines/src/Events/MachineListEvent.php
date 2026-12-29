<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Machines\Models\Machine;

/**
 * A machine was added to, renamed in or removed from the machines.
 */
#[PlacedIn(Machine::class, 'machineId')]
interface MachineListEvent extends BusMessage
{
    /**
     * The machine or the line it is about.
     */
    public string $machineId { get; }
}
