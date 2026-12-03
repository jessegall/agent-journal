<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tasks;

use Domain\Tasks\Events\TaskStarted;
use RuntimeException;

/**
 * A transaction listener that fails inside the start of a task, so the start must roll back with its stack.
 */
final readonly class FailsInsideStart
{
    public function handle(TaskStarted $started): void
    {
        throw new RuntimeException("The work inside starting {$started->taskId} failed.");
    }
}
