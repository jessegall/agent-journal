<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssignedIdSource;
use App\Assignments\Contracts\AssigneeSource;
use App\Assignments\Contracts\AssignmentSource;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Shell\Enums\ReadView;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\RecordPage;
use Domain\Tasks\Contracts\TaskSource as TaskSourceContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\Support\TaskListQuery;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskDetail;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Enums\TaskHolderChoice;
use Domain\Tasks\Http\Resolvers\TaskListPageResolver;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * The tasks every signed-in actor sees, ordered by id: a page of them, where the holder filter is a subquery of Core's
 * assignments, one task, the tasks the calling agent holds, read in one snapshot, and the task it works on now.
 *
 * @deprecated
 */
final readonly class TaskSource implements TaskSourceContract
{
    public function __construct(

        private CurrentActor $actors,
        private AssigneeSource $assignees,
        private AssignedIdSource $assignments,
        private TaskVisibility $visibility,
        private AssignmentTransaction $transaction,
        private AssignmentSource $heldAssignments,

    ) {}

    public function list(TaskListSelection $filters): TaskList
    {
        $listed = $this->listed($filters);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $tasks = TaskListPageResolver::of($listed, $page)->resolve();

        return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
    }

    public function details(string $taskId, ReadView $view): TaskDetail
    {
        $this->visibility->requireVisible($taskId);
        $task = TaskResolver::one($taskId)->resolve();

        $holder = $this->assignees->holdersOfRecords(
            [$task->assignmentIdentity()],
        )->forRecord($task->assignmentIdentity());

        $single = $task->newCollection([$task]);
        $execution = TaskExecutionResolver::of($single, $this->currentRunsOf($single))->resolve()[$task->id];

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
        $executions = TaskExecutionResolver::of($tasks, $this->currentRunsOf($tasks))->resolve();

        $taskCards = $tasks->map(
            fn (Task $task) => $task->card($holders->forRecord($task->assignmentIdentity()), $executions[$task->id]),
        );

        return array_values($taskCards->all());
    }

    /**
     * The tasks the filters list, held as the filters choose.
     */
    private function listed(TaskListSelection $filters): TaskListQuery
    {
        $caller = AssigneeIdentity::of($this->actors->actor());
        $list = TaskListQuery::of($filters->search, $filters->states);

        return match ($filters->holder) {
            TaskHolderChoice::Any => $list,
            TaskHolderChoice::Unassigned => $this->unassignedListed($list),
            TaskHolderChoice::Caller => $this->listedHeldBy($caller, $list),
        };
    }

    /**
     * The listed tasks nobody holds.
     */
    private function unassignedListed(TaskListQuery $list): TaskListQuery
    {
        $assignedIds = $this->assignments->assignedIds(TaskType::linkType());

        return $list->outsideSelected($assignedIds);
    }

    /**
     * The listed tasks the holder holds.
     */
    private function listedHeldBy(AssigneeIdentity $holder, TaskListQuery $list): TaskListQuery
    {
        $heldIds = $this->assignments->heldIds(TaskType::linkType(), $holder);

        return $list->amongSelected($heldIds);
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

        $list = TaskListQuery::of($filters->search, $filters->states);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $tasks = TaskListPageResolver::of($list->among($heldIds), $page)->resolve();

        return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
    }
}
