<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use App\Bus\Attributes\AtomicChildren;
use Domain\Tasks\Commands\AttachTaskStartWait\AttachTaskStartWaitCommand;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskStartWaitService;
use Generator;

#[AtomicChildren('The kept wait goes on the stack with its recording.')]
final readonly class RecordTaskStartWaitHandler extends TaskCommandHandler
{
    public function __construct(private TaskStartWaitService $waits) {}

    /**
     * Keeps the caller's wait when the task, read again under the graph lock, is still unstarted and still waits, and
     * puts it on the caller's stacks; a newer wait replaces the caller's older one.
     *
     * @return Generator<int, AttachTaskStartWaitCommand, null, null>
     */
    public function handle(RecordTaskStartWaitCommand $command, Task $subject): Generator
    {
        $attach = $this->waits->remember($subject->id, $command->dispatchedBy());

        if ($attach !== null) {
            yield $attach;
        }

        return null;
    }
}
