<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FinishTask;

use App\Bus\Contracts\CommandFactCollector;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Exceptions\TaskRunFinished;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskRunResolver;
use PhpOption\Option;

final readonly class FinishTaskHandler extends TaskCommandHandler
{
    public function __construct(private CommandFactCollector $facts, #[Resolver]
        private TaskRunResolver $taskRunResolver) {}

    /**
     * Finishes the task, then its run.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskRunFinished
     * @throws TaskChangedSinceRead
     */
    public function handle(FinishTaskCommand $command, Task $task): void
    {
        $this->assertCurrentTaskRun($task, $command->runNumber);

        if ($command->expectedRevision !== null && $command->expectedRevision !== $task->revision) {
            throw TaskChangedSinceRead::now($task->number, $task->status, $task->run_number);
        }

        $run = $this->taskRunResolver->currentFor($task)->resolve();

        $this->facts->holdUntilReturn(fn () => self::finishWithRun($command, $task, $run));
    }

    /**
     * @param  Option<TaskRun>  $run
     */
    private static function finishWithRun(FinishTaskCommand $command, Task $task, Option $run): void
    {
        $task->finish($command->note);

        if ($run->isDefined()) {
            $run->get()->finish($command->note);
        }
    }
}
