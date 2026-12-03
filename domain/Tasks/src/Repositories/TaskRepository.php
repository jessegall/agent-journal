<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\Contracts\AssignmentQuery;
use App\Assignments\Contracts\AssignmentRepository;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Shell\Enums\ReadView;
use App\States\Contracts\Work\CurrentState;
use App\States\Frames\Frame;
use App\Support\Assign\AssigneeIdentity;
use Domain\Tasks\Contracts\TaskRepository as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Enums\TaskHolderFilter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Repositories\Support\TaskExecutionReader;
use Domain\Tasks\Support\States\WorkOnTaskState;
use Domain\Tasks\Support\TaskType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;

/**
 * The tasks every signed-in actor sees, ordered by id: a page of them, where the holder filter is a subquery of Core's
 * assignments, one task, the tasks the calling agent holds, read in one snapshot, and the task it works on now.
 */
final readonly class TaskRepository implements TaskResolverContract
{
    public function __construct(
        private CurrentActor $actors,
        private AssigneeRepository $assignees,
        private TaskExecutionReader $executions,
        private AssignmentQuery $assignments,
        private TaskVisibility $visibility,
        private AssignmentTransaction $transaction,
        private AssignmentRepository $heldAssignments,
        private CurrentState $states,
    ) {}

    public function list(TaskFilters $filters): TaskList
    {
        $matching = $this->matching($filters);
        $total = $matching->clone()->count();
        $tasks = $matching->orderBy('id')->forPage($filters->page->number, $filters->page->size)->get();

        return $this->listOf($tasks, $filters, $total);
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

        return $this->assignedTo($holder, $filters);
    }

    public function assignedTo(AssigneeIdentity $holder, TaskFilters $filters): TaskList
    {
        return $this->transaction->run(function () use ($filters, $holder): TaskList {
            $heldIds = $this->heldAssignments->allRecordIdsFor(Task::linkType(), $holder);

            $matching = Task::query()->amongIds($heldIds)->matching($filters->search)->inStates($filters->states);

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
        $cards = $this->cardsOfTasks($tasks);

        return new TaskList($cards, $filters->page, $total);
    }

    /**
     * @return Builder<Task>
     */
    public function query(): Builder
    {
        $this->actors->actor();

        return Task::query()->oldestFirst();
    }

    /**
     * @param  EloquentCollection<int, Task>  $tasks
     * @return list<TaskCard>
     */
    public function cardsOfTasks(EloquentCollection $tasks): array
    {
        $identities = array_values($tasks->map(fn (Task $task) => $task->assignmentIdentity())->all());
        $holders = $this->assignees->holdersOfRecords($identities);
        $executions = $this->executions->of($tasks);

        $taskCards = $tasks->map(
            fn (Task $task) => $task->card($holders->forRecord($task->assignmentIdentity()), $executions[$task->id]),
        );

        return array_values($taskCards->all());
    }

    /**
     * @return Builder<Task>
     */
    private function matching(TaskFilters $filters): Builder
    {
        $caller = AssigneeIdentity::of($this->actors->actor());

        $tasks = Task::query()->matching($filters->search)->inStates($filters->states);

        return $this->heldAs(
            $tasks,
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
