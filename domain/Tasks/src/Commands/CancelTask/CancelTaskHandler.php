<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CancelTask;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

final readonly class CancelTaskHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

    ) {}

    /**
     * Under the task's lock: only an open, started or blocked task cancels, and only at the revision and latest run the
     * caller read when it names them.
     *
     * @throws TaskChangedSinceRead
     */
    public function handle(CancelTaskCommand $command): void
    {
        $task = $this->task->resolve();

        $this->assertCancellable($task, $command);
        $task->cancel($command->reason);
    }

    private function assertCancellable(Task $task, CancelTaskCommand $command): void
    {
        $number = $task->number;
        $status = $task->status;

        if ($status->hasEnded()) {
            throw TaskChangedSinceRead::notCancellable($number, $status);
        }

        $expectedRevision = $command->expectedRevision;

        $isRevisionMoved = $expectedRevision !== null && $expectedRevision !== $task->revision;
        $expectedRunNumber = $command->expectedRunNumber;
        $runNumber = $task->run_number;

        $isRunMoved = $expectedRunNumber !== null && $expectedRunNumber !== $runNumber;

        if ($this->hasStaleTaskOrRun($isRevisionMoved, $isRunMoved)) {
            throw TaskChangedSinceRead::now($number, $status, $runNumber);
        }
    }

    private function hasStaleTaskOrRun(bool $isRevisionMoved, bool $isRunMoved): bool
    {
        return $isRevisionMoved || $isRunMoved;
    }
}
