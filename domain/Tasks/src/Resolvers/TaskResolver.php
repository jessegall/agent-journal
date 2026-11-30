<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssigneeResolver;
use App\Assignments\Contracts\AssignmentQuery;
use App\Assignments\Contracts\AssignmentResolver;
use App\Assignments\Contracts\AssignmentTransaction;
use App\CommandRules\Enums\ReadView;
use App\Http\Components\Collection\LayoutRowData;
use App\States\Contracts\Work\CurrentState;
use App\States\Frames\Frame;
use App\Support\AssigneeIdentity;
use Domain\Tasks\Contracts\TaskResolver as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Enums\TaskHolderFilter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Support\TaskExecutionReader;
use Domain\Tasks\Support\States\WorkOnTaskState;
use Domain\Tasks\Support\TaskType;
use Domain\Tasks\Values\TaskFilters;
use Domain\Tasks\Values\TaskList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;

/**
 * The tasks every signed-in actor sees, ordered by id: a page of them, where the holder filter is a subquery of Core's
 * assignments, one task, the tasks the calling agent holds, read in one snapshot, and the task it works on now.
 */
final readonly class TaskResolver implements TaskResolverContract
{
    public function __construct(
        private CurrentActor $actors,
        private AssigneeResolver $assignees,
        private TaskExecutionReader $executions,
        private AssignmentQuery $assignments,
        private TaskVisibility $visibility,
        private AssignmentTransaction $transaction,
        private AssignmentResolver $heldAssignments,
        private CurrentState $states,
    ) {}

    public function list(TaskFilters $filters): TaskList
    {
        $matching = $this->matching($filters);
        $total = $matching->clone()->count();
        $tasks = $matching->orderBy('id')->forPage($filters->page->number, $filters->page->size)->get();

        return $this->listOf($tasks, $filters, $total);
    }

    /**
     * @return list<LayoutRowData>
     */
    public function preview(TaskFilters $filters, int $limit): array
    {
        $records = $this->matching($filters)->orderBy('id')->limit($limit)->get(['id', 'title', 'status']);

        return array_values($records->map(fn (Task $task) => LayoutRowData::build()
            ->key($task->id)
            ->label($task->title)
            ->value($task->status->standingWord())
            ->finish())->all());
    }

    public function details(string $taskId, ReadView $view): TaskDetails
    {
        $this->visibility->requireVisible($taskId);
        $task = Task::query()->whereKey($taskId)->sole();

        $holder = $this->assignees->holdersOfRecords(
            [$task->assignmentIdentity()],
        )->forRecord($task->assignmentIdentity());

        $execution = $this->executions->of($task->newCollection([$task]))[$task->id];

        if ($view->includesText()) {
            return $task->detailsWithText($holder, $execution);
        }

        return $task->details($holder, $execution);
    }

    public function currentForCaller(): Option
    {
        return $this->states->ofCaller(WorkOnTaskState::class)
            ->flatMap(fn (Frame $frame) => Task::resolveSummaryOf($frame->subject()));
    }

    public function assignedToCaller(TaskFilters $filters): TaskList
    {
        $holder = AssigneeIdentity::of($this->actors->actor());

        return $this->transaction->run(function () use ($filters, $holder): TaskList {
            $heldIds = $this->heldAssignments->allRecordIdsFor(Task::linkType(), $holder);

            $matching = Task::query()->amongIds($heldIds)->matching($filters->search)->inStates($filters->states)
                ->inEnvironments($filters->environmentIds);

            $total = $matching->clone()->count();
            $tasks = $matching->orderBy('id')->forPage($filters->page->number, $filters->page->size)->get();

            return $this->listOf($tasks, $filters, $total);
        });
    }

    /**
     * @param  EloquentCollection<int, Task>  $tasks
     */
    private function listOf(EloquentCollection $tasks, TaskFilters $filters, int $total): TaskList
    {
        $holders = $this->assignees->holdersOfRecords(
            array_values($tasks->map(fn (Task $task) => $task->assignmentIdentity())->all()),
        );

        $executions = $this->executions->of($tasks);

        return new TaskList(
            array_values(
                $tasks->map(
                    fn (Task $task) => $task->card(
                        $holders->forRecord($task->assignmentIdentity()),
                        $executions[$task->id],
                    ),
                )->all(),
            ),
            $filters->page,
            $total,
        );
    }

    /**
     * @return Builder<Task>
     */
    private function matching(TaskFilters $filters): Builder
    {
        $caller = AssigneeIdentity::of($this->actors->actor());

        return $this->heldAs(
            Task::query()->matching($filters->search)->inStates($filters->states)
                ->inEnvironments($filters->environmentIds),
            $filters->holder,
            $caller,
        );
    }

    /**
     * @param  Builder<Task>  $tasks
     * @return Builder<Task>
     */
    private function heldAs(Builder $tasks, TaskHolderFilter $holder, AssigneeIdentity $caller): Builder
    {
        return match ($holder) {
            TaskHolderFilter::Any => $tasks,
            TaskHolderFilter::Unassigned => $tasks->outsideSelectedIds(
                $this->assignments->assignedIds(TaskType::linkType()),
            ),
            TaskHolderFilter::Caller => $tasks->amongSelectedIds(
                $this->assignments->heldIds(TaskType::linkType(), $caller),
            ),
        };
    }
}
