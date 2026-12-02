<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskStartWaitService;

final readonly class RecordTaskStartWaitHandler extends TaskCommandHandler
{
    public function __construct(private TaskStartWaitService $waits) {}

    /**
     * Keeps the caller's wait when the task, read again under the graph lock, is still unstarted and still waits; a
     * newer wait replaces the caller's older one.
     */
    public function handle(RecordTaskStartWaitCommand $command, Task $subject): void
    {
        $this->waits->remember($subject->id, $command->dispatchedBy());
    }
}
