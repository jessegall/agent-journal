<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\Contracts\AssignmentQuery;
use App\Assignments\Contracts\AssignmentRepository;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Shell\Enums\ReadView;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Contracts\TaskRepository as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskDetail;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Enums\TaskHolderChoice;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Repositories\Support\TaskExecutionReader;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resolvers\TaskRunResolver;
use Domain\Tasks\Support\TaskType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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
        #[Resolver]
        private TaskResolver $taskResolver,
        #[Resolver]
        private TaskRunResolver $taskRunResolver,
    ) {}

    public function list(TaskListSelection $filters): TaskList
    {
        $listed = $this->listed($filters);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $tasks = $listed->page($page)->resolve();

        return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
    }

    public function details(string $taskId, ReadView $view): TaskDetail
    {
        $this->visibility->requireVisible($taskId);
        $task = $this->taskResolver->oneById($taskId)->resolve();

        $holder = $this->assignees->holdersOfRecords(
            [$task->assignmentIdentity()],
        )->forRecord($task->assignmentIdentity());

        $single = $task->newCollection([$task]);
        $execution = $this->executions->of($single, $this->currentRunsOf($single))[$task->id];

        if ($view->includesText()) {
            return $task->detailsWithText($holder, $execution);
        }

        return $task->details($holder, $execution);
    }

    public function assignedToCaller(TaskListSelection $filters): TaskList
    {
        $holder = AssigneeIdentity::of($this->actors->actor());

        return $this->assignedTo($holder, $filters);
    }

    public function assignedTo(AssigneeIdentity $holder, TaskListSelection $filters): TaskList
    {
        return $this->transaction->run(fn (): TaskList => $this->heldTasks($filters, $holder));
    }

    /**
     * @param  Collection<int, Task>  $tasks
     */
    private function listOf(Collection $tasks, TaskListSelection $filters, int $total): TaskList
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
     * @param  Collection<int, Task>  $tasks
     * @return list<TaskCard>
     */
    public function cardsOfTasks(Collection $tasks): array
    {
        $identities = array_values($tasks->map(fn (Task $task) => $task->assignmentIdentity())->all());
        $holders = $this->assignees->holdersOfRecords($identities);
        $executions = $this->executions->of($tasks, $this->currentRunsOf($tasks));

        $taskCards = $tasks->map(
            fn (Task $task) => $task->card($holders->forRecord($task->assignmentIdentity()), $executions[$task->id]),
        );

        return array_values($taskCards->all());
    }

    /**
     * The tasks the filters list, held as the filters choose.
     *
     * @return ScopedRecordSelection<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    private function listed(TaskListSelection $filters): ScopedRecordSelection
    {
        $caller = AssigneeIdentity::of($this->actors->actor());
        $search = $filters->search;
        $states = $filters->states;

        return match ($filters->holder) {
            TaskHolderChoice::Any => $this->taskResolver->listed($search, $states),
            TaskHolderChoice::Unassigned => $this->unassignedListed($search, $states),
            TaskHolderChoice::Caller => $this->listedHeldBy($caller, $search, $states),
        };
    }

    /**
     * The listed tasks nobody holds.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    private function unassignedListed(string|null $search, array $states): ScopedRecordSelection
    {
        $assignedIds = $this->assignments->assignedIds(TaskType::linkType());

        return $this->taskResolver->listedOutside($assignedIds, $search, $states);
    }

    /**
     * The listed tasks the holder holds.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    private function listedHeldBy(AssigneeIdentity $holder, string|null $search, array $states): ScopedRecordSelection
    {
        $heldIds = $this->assignments->heldIds(TaskType::linkType(), $holder);

        return $this->taskResolver->listedAmong($heldIds, $search, $states);
    }

    /**
     * The current run of each started task, keyed by task id, read in one bounded query.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, TaskRun>
     */
    private function currentRunsOf(Collection $tasks): array
    {
        $pairs = array_values($tasks->map(self::currentRunPairOf(...))->all());

        return $this->taskRunResolver->forPairs($pairs)->resolve()->keyBy('task_id')->all();
    }

    /**
     * The task and the number of its current run, as the run read looks it up.
     *
     * @return array{0: string, 1: int}
     */
    private static function currentRunPairOf(Task $task): array
    {
        return [
            $task->id,
            $task->run_number,
        ];
    }

    private function heldTasks(TaskListSelection $filters, AssigneeIdentity $holder): TaskList
    {
        $heldIds = $this->heldAssignments->allRecordIdsFor(Task::linkType(), $holder);

        $listed = $this->taskResolver->listedHeld($heldIds, $filters->search, $filters->states);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $tasks = $listed->page($page)->resolve();

        return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
    }
}
