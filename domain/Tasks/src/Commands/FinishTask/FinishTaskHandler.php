<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FinishTask;

use App\Bus\Contracts\CommandFactCollector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Exceptions\TaskRunFinished;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

final readonly class FinishTaskHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CommandFactCollector $facts,

    ) {}

    /**
     * Finishes the task, then its run.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskRunFinished
     * @throws TaskChangedSinceRead
     */
    public function handle(FinishTaskCommand $command): void
    {
        $task = $this->task->resolve();

        $this->assertCurrentTaskRun($task, $command->runNumber);

        $expectedRevision = $command->expectedRevision;

        if ($this->hasChangedRevision($expectedRevision, $task)) {
            throw TaskChangedSinceRead::now($task->number, $task->status, $task->run_number);
        }

        $run = $task->current_run;

        $this->facts->holdUntilReturn(fn () => self::finishWithRun($command, $task, $run));
    }

    /**
     * @param  Option<TaskRun>  $run
     */
    private static function finishWithRun(FinishTaskCommand $command, Task $task, Option $run): void
    {
        $note = $command->note;

        $task->finish($note);

        if ($run->isDefined()) {
            $run->get()->finish($note);
        }
    }

    /** @phpstan-assert-if-true !=null $expectedRevision */
    private function hasChangedRevision(int|null $expectedRevision, \Domain\Tasks\Models\Task $task): bool
    {
        return $expectedRevision !== null && $expectedRevision !== $task->revision;
    }
}
