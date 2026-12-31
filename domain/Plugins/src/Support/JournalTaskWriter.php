<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Support\RecordAddressReader;
use Domain\Plugins\Contracts\FindingTaskWriter;
use Domain\Plugins\Dto\FindingTaskDraft;
use Domain\Plugins\Dto\FindingTaskMark;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * Makes the tasks of findings among the tasks of the journal.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class JournalTaskWriter implements FindingTaskWriter
{
    public function __construct(
        private TasksApi $tasks,
        private ActorNameReader $names,
        private RecordAddressReader $addresses,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(FindingTaskDraft $draft): string
    {
        return $this->tasks->create($draft->title, $draft->brief, $draft->holderActorId, $draft->projectId)->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openMarks(array $taskIds): array
    {
        return $this->tasks->findManyById($taskIds)
            ->reject(static fn (TaskContract $task): bool => $task->hasEnded())
            ->mapWithKeys(fn (TaskContract $task): array => [$task->id => $this->markOf($task)])
            ->all();
    }

    /**
     * How the task is shown.
     */
    private function markOf(TaskContract $task): FindingTaskMark
    {
        $page = $this->addresses->openActionOf(RecordReference::to(Task::class, $task->id));

        $href = $page->flatMap(static fn (PageActionData $action) => $action->href);
        $holder = $task->holderActorId->map($this->names->nameOf(...));

        return new FindingTaskMark($task->number, $holder, $href);
    }
}
