<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor read a task whole.
 */
final readonly class TaskRead implements BusMessage
{
    public function __construct(public string $taskId, public string $readerId) {}
}
