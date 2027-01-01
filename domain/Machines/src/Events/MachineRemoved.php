<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * A machine was removed.
 */
final readonly class MachineRemoved implements MachineEvent, MachineLineEvent, MachineListEvent, MachinePresenceEvent, MachineRightsEvent, MachineRoomEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
