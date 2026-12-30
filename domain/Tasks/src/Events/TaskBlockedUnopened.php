<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent blocked a task that nothing opens again, which concerns the agent that started it.
 */
final readonly class TaskBlockedUnopened implements BusMessage
{
    public function __construct(
        public string $taskId,
        public int $number,
        public string $blockerActorId,
        public string $parentActorId,
    ) {}
}
