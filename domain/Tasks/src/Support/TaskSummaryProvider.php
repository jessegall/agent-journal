<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Agents\Enums\AccessType;
use App\Assignments\Contracts\AssigneeSource;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Assign\AssignmentHolder;
use App\Support\AssignmentHolderReader;
use App\Support\IdList;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Collection;

/**
 * Tasks as a short card shows them: the title, the state, and who holds each, read for one task by its id or for a
 * batch in one query with their holders read together.
 */
final readonly class TaskSummaryProvider implements SummaryProvider
{
    public function __construct(
        private AssigneeSource $assignees,
        private Gate $gate,
    ) {}

    public function icon(): Icon
    {
        return Icon::Tasks;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $unavailable = RecordUnavailable::forModel(Task::class, $id);
        $task = TaskResolver::option($id)->resolve()->getOrThrow($unavailable);

        return $this->summaries($task->newCollection([$task]))[0];
    }

    public function visibleSummaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $readable = TaskResolver::collection($flatIds)->resolve()->filter($this->isReadable(...));

        return $this->summaries($readable);
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return list<RecordSummary>
     */
    private function summaries(Collection $tasks): array
    {
        $holders = $this->assignees->holdersOfRecords(
            array_values($tasks->map(fn (Task $task) => $task->assignmentIdentity())->all()),
        );

        $summaries = $tasks->map(fn (Task $task) => $this->summaryOf($task, $holders));

        return array_values($summaries->all());
    }

    private function isReadable(Task $task): bool
    {
        return $this->gate->allows(AccessType::View->ability(), $task);
    }

    private function summaryOf(Task $task, AssignmentHolderReader $holders): RecordSummary
    {
        $holder = $holders->forRecord($task->assignmentIdentity())
            ->map(fn (AssignmentHolder $assigned) => [new SummaryLine('holder', $assigned->name)])
            ->getOrElse([]);

        return new RecordSummary($task->id, $task->title, $task->status->standing(), $holder);
    }
}
