<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Machines\Models\Machine;

/**
 * A line of a machine was offered, asked for or answered.
 */
#[PlacedIn(Machine::class, 'machineId')]
interface MachineLineEvent extends BusMessage
{
    /**
     * The machine or the line it is about.
     */
    public string $machineId { get; }
}
