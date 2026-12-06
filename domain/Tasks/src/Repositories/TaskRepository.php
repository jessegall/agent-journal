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
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Tasks\Contracts\TaskRepository as TaskResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Enums\TaskHolderChoice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Repositories\Support\TaskExecutionReader;
use Domain\Tasks\Resolvers\TaskResolver;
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
    ) {}

    public function list(TaskFilters $filters): TaskList
    {
        $listed = $this->listed($filters);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $tasks = $listed->page($page)->resolve();

        return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
    }

    public function details(string $taskId, ReadView $view): TaskDetails
    {
        $this->visibility->requireVisible($taskId);
        $task = $this->taskResolver->oneById($taskId)->resolve();

        $holder = $this->assignees->holdersOfRecords(
            [$task->assignmentIdentity()],
        )->forRecord($task->assignmentIdentity());

        $execution = $this->executions->of($task->newCollection([$task]))[$task->id];

        if ($view->includesText()) {
            return $task->detailsWithText($holder, $execution);
        }

        return $task->details($holder, $execution);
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

            $listed = $this->taskResolver->listedHeld($heldIds, $filters->search, $filters->states);
            $page = new RecordPage($filters->page->number, $filters->page->size);
            $tasks = $listed->page($page)->resolve();

            return $this->listOf($tasks->getCollection(), $filters, $tasks->total());
        });
    }

    /**
     * @param  Collection<int, Task>  $tasks
     */
    private function listOf(Collection $tasks, TaskFilters $filters, int $total): TaskList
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
        $executions = $this->executions->of($tasks);

        $taskCards = $tasks->map(
            fn (Task $task) => $task->card($holders->forRecord($task->assignmentIdentity()), $executions[$task->id]),
        );

        return array_values($taskCards->all());
    }

    /**
     * The tasks the filters list, held as the filters choose.
     *
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    private function listed(TaskFilters $filters): ScopedRecords
    {
        $caller = AssigneeIdentity::of($this->actors->actor());
        $search = $filters->search;
        $states = $filters->states;

        return match ($filters->holder) {
            TaskHolderChoice::Any => $this->taskResolver->listed($search, $states),
            TaskHolderChoice::Unassigned => $this->taskResolver->listedOutside(
                $this->assignments->assignedIds(TaskType::linkType()),
                $search,
                $states,
            ),
            TaskHolderChoice::Caller => $this->taskResolver->listedAmong(
                $this->assignments->heldIds(TaskType::linkType(), $caller),
                $search,
                $states,
            ),
        };
    }
}
