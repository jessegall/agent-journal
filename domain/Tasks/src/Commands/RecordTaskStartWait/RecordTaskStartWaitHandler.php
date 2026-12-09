<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use App\Bus\Contracts\AdvisoryLock;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\ResolvesTaskWaits;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Keeps the wait of an agent whose start was refused, once that start rolled back: the task is read again under the
 * graph lock, and a wait is kept only while it is still unstarted and still waits; it replaces the agent's older one.
 */
final readonly class RecordTaskStartWaitHandler extends TaskCommandHandler
{
    use LocksTaskGraph;
    use ResolvesTaskWaits;

    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $advisoryLock,

    ) {}

    public function handle(RecordTaskStartWaitCommand $command): void
    {
        $task = $this->task->resolve();

        $task = $this->lockTaskForStart($task);
        $unmet = $this->unmetPrerequisiteIdsOf($task);
        $status = $task->status;

        if ($this->needsNoWait($status, $unmet)) {
            return;
        }

        $this->supersedeOpenWaits($task);
        $task->createTaskStartWait($command->actor(), $unmet);
    }

    private function supersedeOpenWaits(Task $task): void
    {
        foreach ($task->openStartWaits as $older) {
            $older->endWith(TaskStartWaitEnd::Superseded);
        }
    }

    /**
     * @param  array<array-key, mixed>  $unmet
     *
     * @phpstan-assert-if-false !=array{} $unmet
     */
    private function needsNoWait(TaskStatus $status, array $unmet): bool
    {
        return $status === TaskStatus::Started || $status->hasEnded() || $unmet === [];
    }
}
