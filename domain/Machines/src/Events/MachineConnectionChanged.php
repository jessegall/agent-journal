<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * A machine came online, went offline or was refused.
 */
final readonly class MachineConnectionChanged implements MachineEvent, MachinePresenceEvent, MachineRoomEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
