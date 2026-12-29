<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * A machine got another name.
 */
final readonly class MachineRenamed implements MachineEvent, MachineListEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
