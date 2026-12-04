<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Assignments\Contracts\AssigneeRepository;
use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Assign\AssignmentHolder;
use App\Support\AssignmentHolders;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tasks as a short card shows them: the title, the state, and who holds each, read for one task by its id or for a
 * batch in one query with their holders read together.
 */
final readonly class TaskSummaries implements SummaryProvider
{
    public function __construct(private AssigneeRepository $assignees, private CurrentAuthorizer $authorizer) {}

    public function icon(): Icon
    {
        return Icon::Tasks;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $task = Task::query()->whereKey($id)->firstOr(RecordUnavailable::throwing()->forModel(Task::class, $id));

        return $this->summaries($task->newCollection([$task]))[0];
    }

    public function ownerOf(string $id): ProjectOwner
    {
        $task = Task::query()
            ->whereKey($id)
            ->firstOr(RecordUnavailable::throwing()->forModel(Task::class, $id));

        return $task->projectOwner();
    }

    public function visibleSummaries(array $ids): array
    {
        $readable = Task::query()
            ->whereKey($ids)
            ->get()
            ->filter(
                fn (Task $task) => $this->authorizer->filterActions(
                    TaskPolicy::class,
                    $task,
                    [AccessType::Read],
                ) !== [],
            );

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

    private function summaryOf(Task $task, AssignmentHolders $holders): RecordSummary
    {
        $holder = $holders->forRecord($task->assignmentIdentity())
            ->map(fn (AssignmentHolder $assigned) => [new SummaryLine('holder', $assigned->name)])
            ->getOrElse([]);

        return new RecordSummary($task->id, $task->title, $task->status->standing(), $holder);
    }
}
