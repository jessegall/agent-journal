<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

/**
 * A machine was offered, connected or removed.
 */
final readonly class MachineChanged implements MachineEvent
{
    public function __construct(public string $machineId, public string $actorId) {}
}
