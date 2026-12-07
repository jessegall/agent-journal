<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\Contracts\AssignmentRepository;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Assignments\Contracts\SharedHolderQuery;
use App\Records\Models\AssignmentRecord;
use App\Shell\Enums\ReadView;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Contracts\TaskRepository as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskDetail;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Enums\TaskHolderChoice;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Repositories\Support\TaskExecutionReader;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\TaskType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * The tasks every signed-in actor sees, ordered by id: a page of them, where the holder filter is a subquery of Core's
 * assignments, one task, the tasks the calling agent holds, read in one snapshot, and the task it works on now.
 */
final readonly class TaskRepository implements TaskResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private AssigneeRepository $assignees,
        private TaskExecutionReader $executions,
        private SharedHolderQuery $sharedHolders,
        private TaskVisibility $visibility,
        private AssignmentTransaction $transaction,
        private AssignmentRepository $heldAssignments,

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
        $task = $this->task->one($taskId)->resolve();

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
     * @return ScopedRecordSelection<Task>
     */
    private function listed(TaskListSelection $filters): ScopedRecordSelection
    {
        $caller = AssigneeIdentity::of($this->actors->actor());
        $search = $filters->search;
        $states = $filters->states;

        return match ($filters->holder) {
            TaskHolderChoice::Any => $this->task->listed($search, $states),
            TaskHolderChoice::Unassigned => $this->unassignedListed($search, $states),
            TaskHolderChoice::Caller => $this->listedHeldBy($caller, $search, $states),
        };
    }

    /**
     * The listed tasks nobody holds.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task>
     */
    private function unassignedListed(string|null $search, array $states): ScopedRecordSelection
    {
        $assignedIds = AssignmentRecord::query()->assignedRecordIds(TaskType::linkType());

        return $this->task->listedOutside($assignedIds, $search, $states);
    }

    /**
     * The listed tasks the holder holds.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task>
     */
    private function listedHeldBy(AssigneeIdentity $holder, string|null $search, array $states): ScopedRecordSelection
    {
        $sharedWith = $this->sharedHolders->sharedWith($holder);
        $heldIds = AssignmentRecord::query()
            ->acrossSignIns()
            ->recordIds()
            ->withRecordType(TaskType::linkType())
            ->heldOrShared($holder, $sharedWith);

        return $this->task->listedAmong($heldIds, $search, $states);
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

        $records = new EloquentCollection($tasks->all());
        $records->load(['runs' => static fn (HasMany $runs) => $runs->ofAnyPair($pairs)]);

        return $records->flatMap(static fn (Task $task) => $task->runs)->keyBy('task_id')->all();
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

        $listed = $this->task->listedHeld($heldIds, $filters->search, $filters->states);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $tasks = $listed->page($page)->resolve();

        return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
    }
}
