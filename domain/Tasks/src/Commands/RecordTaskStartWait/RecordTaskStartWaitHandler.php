<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskStartWaitService;

final readonly class RecordTaskStartWaitHandler extends TaskCommandHandler
{
    public function __construct(private TaskStartWaitService $waits) {}

    public function handle(RecordTaskStartWaitCommand $command, Task $subject): void
    {
        $this->waits->remember($subject->id, $command->dispatchedBy());
    }
}
