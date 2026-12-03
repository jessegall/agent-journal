<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\EventCalls\Tasks\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

final readonly class TaskClosed implements Event
{
    use DefersUntilCommit;

    public function __construct(public int $taskId) {}
}
