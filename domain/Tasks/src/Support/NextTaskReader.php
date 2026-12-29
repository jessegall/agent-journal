<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Contracts\TaskPrecedence;
use Domain\Tasks\Dto\DecidedPriority;
use Domain\Tasks\Dto\NextTask;
use Domain\Tasks\Dto\TaskGroup;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;

/**
 * The one rule for which task an agent takes next, with none started: a critical one first, then the tasks of started
 * plans in their order, then the rest by priority. An agent nobody gave work also takes tasks nobody has.
 */
final readonly class NextTaskReader
{
    public function __construct(
        private WorkingProjectReader $projects,
        private TaskStartHolds $holds,
        private TaskPriorityReader $priorities,
        private Journal $journal,
        private AgentsApi $agents,
        private ActorResolver $actors,
        private WorkerAccess $workers,
    ) {}

    /**
     * The task the journal may hand the agent next; none while it has one started or when nothing is left for it where
     * it works.
     *
     * @param  string  $actorId
     * @return Option<Task>
     */
    public function startableBy(string $actorId): Option
    {
        return $this->openTaskOf($actorId)->map(static fn (NextTask $next): Task => $next->task);
    }

    /**
     * The same task, with what the agent reads it as.
     *
     * @param  string  $actorId
     * @return Option<NextTask>
     */
    public function openTaskOf(string $actorId): Option
    {
        if (Task::query()->heldBy($actorId)->withStatuses(TaskStatus::Started)->exists()) {
            return new None();
        }

        $counted = $this->countedPrioritiesOf($actorId);

        if ($counted->isEmpty()) {
            return new None();
        }

        $groups = $this->groupsOf($actorId, self::idsOf($counted));
        $free = $this->holds->freeIds(self::inOrder($counted, $groups));

        return Option::fromValue(array_first($free))
            ->flatMap(Task::findById(...))
            ->map(static fn (Task $task): NextTask => new NextTask($task, self::sourceIn($groups, $task->id)));
    }

    /**
     * The name of the group the task comes from, when it comes from one.
     *
     * @param  string  $actorId
     * @param  string  $taskId
     * @return Option<string>
     */
    public function sourceOf(string $actorId, string $taskId): Option
    {
        return self::sourceIn($this->groupsOf($actorId, [$taskId]), $taskId);
    }

    /**
     * The priority that counts of each open task the agent may take, by its id: the highest first, its own before those
     * nobody has, and then the lowest number.
     *
     * @param  string  $actorId
     * @return Collection<array-key, int>
     */
    private function countedPrioritiesOf(string $actorId): Collection
    {
        $projectId = $this->projects->projectOf($actorId);
        $own = Task::query()->heldBy($actorId)->workableIn($projectId);
        $pool = self::prioritiesOf($own)->union($this->freePrioritiesOf($actorId, $projectId));

        $decided = $this->priorities->decidedFor(self::idsOf($pool));

        return $pool
            ->map(static fn (mixed $priority, string $id): int => self::countedOf($id, (int) $priority, $decided))
            ->sortDesc();
    }

    /**
     * The priority of each open task nobody has that the agent may take, by its id; none for an agent that does work
     * another one gave it, or one the journal uses for itself.
     *
     * @param  string  $actorId
     * @param  Option<string>  $projectId  the project the agent works in
     * @return Collection<array-key, mixed>
     */
    private function freePrioritiesOf(string $actorId, Option $projectId = new None()): Collection
    {
        $filters = AgentFilters::forActors($actorId)->listed()->withoutHandedWork();

        if (! $this->agents->exists($filters)) {
            return new Collection();
        }

        $priorities = self::prioritiesOf(Task::query()->free()->workableOnlyIn($projectId));
        $openIds = self::idsOf($this->openToAmong($actorId, $priorities));

        return $priorities->only($openIds);
    }

    /**
     * Those of the tasks whose maker, or whoever gave it last, may put the agent to work.
     *
     * @param  string  $actorId
     * @param  Collection<array-key, mixed>  $priorities  by the id of each task
     * @return Collection<array-key, mixed>
     */
    private function openToAmong(string $actorId, Collection $priorities): Collection
    {
        if ($priorities->isEmpty()) {
            return $priorities;
        }

        $senders = Task::query()->whereKey(self::idsOf($priorities))->toBase()
            ->get(['id', 'actor_id', 'giver_actor_id'])
            ->mapWithKeys(static fn (object $task): array => [$task->id => $task->giver_actor_id ?? $task->actor_id]);

        $open = [];

        return $priorities->filter(function (mixed $priority, string $taskId) use ($actorId, $senders, &$open): bool {
            $senderId = (string) $senders[$taskId];

            return $open[$senderId] ??= $this->isOpenTo($senderId, $actorId);
        });
    }

    /**
     * Whether the one with the id may put the agent to work; anyone may whose record is gone.
     */
    private function isOpenTo(string $senderId, string $actorId): bool
    {
        return $this->actors->findActor($senderId)
            ->map(fn (Actor $sender): bool => $this->workers->isOpenTo($sender, $actorId))
            ->getOrElse(true);
    }

    /**
     * The priority of each open task of the query that starts by itself, by its id, the lowest number first.
     *
     * @param  ModelQuery<Task>  $tasks
     * @return Collection<array-key, mixed>
     */
    private static function prioritiesOf(ModelQuery $tasks): Collection
    {
        return $tasks
            ->withStatuses(TaskStatus::Open)
            ->starting(TaskStart::ByItself)
            ->lowestNumberFirst()
            ->valuesByKey('priority');
    }

    /**
     * The groups of tasks that come before the agent's other tasks, the first group first.
     *
     * @param  string  $actorId
     * @param  list<string>  $openTaskIds
     * @return list<TaskGroup>
     */
    private function groupsOf(string $actorId, array $openTaskIds): array
    {
        $groups = [];

        foreach ($this->journal->extensions()->implementing(TaskPrecedence::class)->make() as $precedence) {
            array_push($groups, ...$precedence->groupsOf($actorId, $openTaskIds));
        }

        return $groups;
    }

    /**
     * The decided priority of the task, or else its own.
     *
     * @param  string  $taskId
     * @param  int  $own
     * @param  array<string, DecidedPriority>  $decided
     * @return int
     */
    private static function countedOf(string $taskId, int $own, array $decided): int
    {
        if (isset($decided[$taskId])) {
            return $decided[$taskId]->priority;
        }

        return $own;
    }

    /**
     * The first 500 of the tasks in the order they are taken: the critical ones, those of the groups, then the rest.
     *
     * @param  Collection<array-key, int>  $counted  each task's priority by its id, the highest first
     * @param  list<TaskGroup>  $groups
     * @return list<string>
     */
    private static function inOrder(Collection $counted, array $groups): array
    {
        $critical = $counted->filter(static fn (int $priority): bool => $priority >= TaskPriority::Critical->value);
        $inOrder = $critical->keys()->all();

        foreach ($groups as $group) {
            array_push($inOrder, ...array_filter($group->taskIds, $counted->has(...)));
        }

        array_push($inOrder, ...$counted->keys()->all());

        return array_slice(array_values(array_unique($inOrder)), 0, QueryLimit::MOST_RECORDS);
    }

    /**
     * The name of the first group that holds the task.
     *
     * @param  list<TaskGroup>  $groups
     * @param  string  $taskId
     * @return Option<string>
     */
    private static function sourceIn(array $groups, string $taskId): Option
    {
        foreach ($groups as $group) {
            if (in_array($taskId, $group->taskIds, true)) {
                return new Some($group->name);
            }
        }

        return new None();
    }

    /**
     * The ids the values are kept by.
     *
     * @param  Collection<array-key, mixed>  $byId
     * @return list<string>
     */
    private static function idsOf(Collection $byId): array
    {
        return $byId->keys()->map(static fn (int|string $id): string => (string) $id)->values()->all();
    }
}
