<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Data\HoldingProcessData;

/**
 * An agent another started still waits for processes before it can restart.
 */
final readonly class RestartStillHeld implements BusMessage
{
    /**
     * @param  string  $parentActorId  the agent that is told
     * @param  string  $actorId  the agent that waits
     * @param  string  $name  its name
     * @param  list<HoldingProcessData>  $processes
     */
    public function __construct(
        public string $parentActorId,
        public string $actorId,
        public string $name,
        public array $processes,
    ) {}
}
