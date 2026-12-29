<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * A line of a machine was offered, asked for or answered.
 */
final readonly class MachineLineChanged implements MachineEvent, MachineLineEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
