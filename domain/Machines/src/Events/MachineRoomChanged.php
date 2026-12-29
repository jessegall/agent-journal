<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * The room or limits of a machine changed.
 */
final readonly class MachineRoomChanged implements MachineEvent, MachineRoomEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
