<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * A machine got or lost a right.
 */
final readonly class MachineRightsChanged implements MachineEvent, MachineListEvent, MachineRightsEvent, MachinePresenceEvent, MachineLineEvent, MachineRoomEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
