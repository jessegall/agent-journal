<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EditTask;

use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskTargetHandler;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskRevisionChanged;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * @deprecated
 */
final readonly class EditTaskHandler extends TaskCommandHandler implements TaskTargetHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskResolver $task,

    ) {}

    /**
     * @throws TaskMissing
     * @throws TaskRevisionChanged
     */
    public function handle(EditTaskCommand $command): int
    {
        $task = $this->task->byId($command->taskId)->resolve();

        $this->assertRevision($task, $command->expectedRevision);
        $task->describe($command->title ?? $task->title, $command->brief ?? $task->brief);

        return $task->revision;
    }

    private function assertRevision(Task $task, int $expectedRevision): void
    {
        $revision = $task->revision;

        if ($this->hasChangedRevision($revision, $expectedRevision)) {
            throw TaskRevisionChanged::for($task->number, $expectedRevision, $revision);
        }
    }

    private function hasChangedRevision(int $revision, int $expectedRevision): bool
    {
        return $revision !== $expectedRevision;
    }
}
