<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A machine was offered, connected or removed.
 */
final readonly class MachineChanged implements BusMessage
{
    public function __construct(public string $machineId, public string $actorId) {}
}
