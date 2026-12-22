<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The journal started an agent's next task for it.
 */
final readonly class TaskHandedOut implements BusMessage
{
    public function __construct(public string $taskId, public string $holderId) {}
}
