<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\AllowedSenderFilter;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Contracts\TaskPrecedence;
use Domain\Tasks\Dto\DecidedPriority;
use Domain\Tasks\Dto\IdleAgent;
use Domain\Tasks\Dto\NextTask;
use Domain\Tasks\Dto\TaskGroup;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskPlace;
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
        private AllowedSenderFilter $senders,
        private Settings $settings,
        private CheaperAgentReader $cheaper,
    ) {}

    /**
     * Whether the journal may hand the actor tasks; no only for an agent that takes no new ones.
     */
    public function isTakingNewTasks(string $actorId): bool
    {
        return ! $this->agents->exists(AgentFilters::forActors($actorId)->takingNoNewTasks());
    }

    /**
     * The task the journal may hand the agent next; none while it has one started, while it takes no new tasks, or when
     * nothing is left for it where it works.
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
        $isBusy = Task::query()->heldBy($actorId)->withStatuses(TaskStatus::Started)->exists();

        if ($isBusy || ! $this->isTakingNewTasks($actorId)) {
            return new None();
        }

        $counted = $this->countedPrioritiesOf($actorId);

        if ($counted->isEmpty()) {
            return new None();
        }

        $groups = $this->groupsOf($actorId, self::idsOf($counted));
        $free = [];

        foreach (array_chunk(self::inOrder($counted, $groups), QueryLimit::RECORD_LIMIT) as $part) {
            $free = $this->holds->freeIds($part);

            if ($free !== []) {
                break;
            }
        }

        return Option::fromValue(array_first($free))
            ->flatMap(Task::findById(...))
            ->map(static fn (Task $task): NextTask => new NextTask($task, self::sourceIn($groups, $task->id)));
    }

    /**
     * The agents with nothing to do that a task nobody has is left to in place of this one, as their models are cheaper.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function cheaperFor(string $actorId): array
    {
        if (Task::query()->free()->doesntExist()) {
            return [];
        }

        $projectId = $this->projects->projectOf($actorId);
        [$priorities, $reach, $tasks] = $this->freePoolOf($actorId, $projectId);

        return array_values(array_unique($this->leftToCheaper($priorities, $reach, $tasks)));
    }

    /**
     * The place of each of the tasks in the line of the agent that has it, from 1, by the task's id; a task that is not
     * open, starts by hand or is nobody's has none. The line holds the agent's own tasks in the order it takes them.
     *
     * @param  Collection<array-key, Task>  $tasks
     * @return array<string, int>
     */
    public function placesInLine(Collection $tasks): array
    {
        $waiting = $tasks->filter(static fn (Task $task): bool => $task->status === TaskStatus::Open
            && $task->start === TaskStart::ByItself
            && $task->holder_actor_id->isDefined());

        $holderIds = $waiting->map(static fn (Task $task): string => $task->holder_actor_id->get())->unique();

        if ($holderIds->isEmpty()) {
            return [];
        }

        $places = [];

        foreach ($this->linesOf($holderIds->values()->all()) as $line) {
            foreach ($line as $index => $taskId) {
                $places[$taskId] = $index + 1;
            }
        }

        return array_intersect_key($places, $waiting->keyBy('id')->all());
    }

    /**
     * The open tasks of each of the agents in the order it takes them, read together.
     *
     * @param  list<string>  $holderIds
     * @return array<string, list<string>>
     */
    private function linesOf(array $holderIds): array
    {
        $filters = AgentFilters::forActors($holderIds)->limit(QueryLimit::RECORD_LIMIT);
        $agentIds = $this->agents->findMany($filters)->pluck('actorId')->values()->all();

        if ($agentIds === []) {
            return [];
        }

        $projects = $this->projects->projectsOf($agentIds);

        $own = Task::query()
            ->heldBy(...$agentIds)
            ->withStatuses(TaskStatus::Open)
            ->starting(TaskStart::ByItself)
            ->lowestNumberFirst()
            ->inParts()
            ->collect()
            ->filter(static fn (Task $task): bool => self::isWorkable($task, $projects))
            ->keyBy('id');

        $decided = $this->priorities->decidedForKeys($own);
        $counted = [];

        foreach ($own->groupBy(static fn (Task $task): string => $task->holder_actor_id->get()) as $holderId => $held) {
            $counted[$holderId] = $held
                ->mapWithKeys(static fn (Task $task): array => [
                    $task->id => self::countedOf($task->id, $task->priority, $decided),
                ])
                ->sortDesc();
        }

        $groups = $this->groupsOfEach(array_map(self::idsOf(...), $counted));
        $lines = [];

        foreach ($counted as $holderId => $priorities) {
            $lines[$holderId] = self::inOrder($priorities, $groups[$holderId] ?? []);
        }

        return $lines;
    }

    /**
     * Whether the task is one the agent can work on where it works.
     *
     * @param  Task  $task
     * @param  array<string, string>  $projects  the project of each agent, by its actor id
     * @return bool
     */
    private static function isWorkable(Task $task, array $projects): bool
    {
        if ($task->place === TaskPlace::Outside) {
            return true;
        }

        return Option::fromArraysValue($projects, $task->holder_actor_id->get())
            ->filter(static fn (string $projectId): bool => $task->project_id->select($projectId)->isDefined())
            ->isDefined();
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

        $decided = $this->priorities->decidedForKeys($pool);

        return $pool
            ->map(static fn (mixed $priority, string $id): int => self::countedOf($id, (int) $priority, $decided))
            ->sortDesc();
    }

    /**
     * The priority of each open task nobody has that the agent is to take, by its id: those no cheaper agent with nothing
     * to do is left.
     *
     * @param  string  $actorId
     * @param  Option<string>  $projectId  the project the agent works in
     * @return Collection<array-key, mixed>
     */
    private function freePrioritiesOf(string $actorId, Option $projectId = new None()): Collection
    {
        [$priorities, $reach, $tasks] = $this->freePoolOf($actorId, $projectId);

        return $priorities->except(array_keys($this->leftToCheaper($priorities, $reach, $tasks)));
    }

    /**
     * The priority of each open task nobody has that the agent may take, by its id, and the hardest task its model
     * reaches; none for an agent that does work another one gave it, or one the journal uses for itself, and none harder
     * than it reaches.
     *
     * @param  string  $actorId
     * @param  Option<string>  $projectId  the project the agent works in
     * @return array{Collection<array-key, mixed>, int, Collection<string, Task>}
     */
    private function freePoolOf(string $actorId, Option $projectId = new None()): array
    {
        $filters = AgentFilters::forActors($actorId)->listed()->withoutHandedWork();
        $agent = $this->agents->findFirst($filters);

        // The model's reach is read only while there is something to weigh it against, as this runs at every turn's end.
        if ($agent->isEmpty() || Task::query()->free()->doesntExist()) {
            return [new Collection(), 0, new Collection()];
        }

        $reach = $agent->get()->model->reach($this->settings);

        $tasks = Task::query()->free()->workableOnlyIn($projectId)->noHarderThan($reach)
            ->starting(TaskStart::ByItself)->lowestNumberFirst()
            ->select(['id', 'actor_id', 'giver_actor_id', 'project_id', 'complexity', 'priority'])
            ->inParts()->collect()->keyBy('id');

        $priorities = $tasks->map(static fn (Task $task): int => $task->priority);
        $openIds = self::idsOf($this->openToAmong($actorId, $priorities, $tasks));

        return [$priorities->only($openIds), $reach, $tasks->only($openIds)];
    }

    /**
     * The tasks to leave to cheaper agents with nothing to do, one for each, the most important first: the agent's actor
     * id by the task's id.
     *
     * @param  Collection<array-key, mixed>  $priorities  by the id of each task
     * @param  int  $reach
     * @param  Collection<string, Task>  $tasks
     * @return array<string, string>
     */
    private function leftToCheaper(Collection $priorities, int $reach, Collection $tasks): array
    {
        if ($priorities->isEmpty()) {
            return [];
        }

        $agents = $this->cheaper->below($reach);

        if ($agents === []) {
            return [];
        }

        $byPriority = $tasks->sortByDesc(static fn (Task $task): int => (int) $priorities[$task->id]);

        $left = [];

        $senderIds = $byPriority
            ->map(static fn (Task $task): string => $task->giver_actor_id->getOrElse($task->actor_id))
            ->unique()->values()->all();

        foreach ($agents as $agent) {
            $openSenders = $this->senders->allowedOf($senderIds, $agent->actorId);

            $task = $byPriority->first(fn (Task $open): bool => ! isset($left[$open->id])
                && $this->isFitFor($open, $agent, $openSenders));

            if ($task !== null) {
                $left[$task->id] = $agent->actorId;
            }
        }

        return $left;
    }

    /**
     * Whether the agent reaches the task, works where it belongs and may be put to work by who gave it.
     *
     * @param  Task  $task
     * @param  IdleAgent  $agent
     * @param  list<string>  $openSenders
     * @return bool
     */
    private function isFitFor(Task $task, IdleAgent $agent, array $openSenders): bool
    {
        $isThere = $task->project_id->isEmpty() || $task->project_id->isSameAs($agent->projectId);
        $senderId = $task->giver_actor_id->getOrElse($task->actor_id);

        return $isThere
            && $task->complexity->getOrElse(TaskComplexity::Normal->value) <= $agent->reach
            && in_array($senderId, $openSenders, true);
    }

    /**
     * Those of the tasks whose maker, or whoever gave it last, may put the agent to work.
     *
     * @param  string  $actorId
     * @param  Collection<array-key, mixed>  $priorities  by the id of each task
     * @param  Collection<string, Task>  $tasks
     * @return Collection<array-key, mixed>
     */
    private function openToAmong(string $actorId, Collection $priorities, Collection $tasks): Collection
    {
        if ($priorities->isEmpty()) {
            return $priorities;
        }

        $senders = $tasks->mapWithKeys(static fn (Task $task): array => [
            $task->id => $task->giver_actor_id->getOrElse($task->actor_id),
        ]);

        $senderIds = $senders->unique()->values()->all();
        $open = $this->senders->allowedOf($senderIds, $actorId);

        return $priorities->filter(static fn (mixed $priority, string $taskId): bool => in_array($senders[$taskId], $open, true));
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
        return $this->groupsOfEach([$actorId => $openTaskIds])[$actorId] ?? [];
    }

    /**
     * The same for several agents at once, by their actor ids.
     *
     * @param  array<string, list<string>>  $openTaskIds
     * @return array<string, list<TaskGroup>>
     */
    private function groupsOfEach(array $openTaskIds): array
    {
        $groups = [];

        foreach ($this->journal->extensions()->implementing(TaskPrecedence::class)->make() as $precedence) {
            foreach ($precedence->groupsOfEach($openTaskIds) as $actorId => $found) {
                $groups[$actorId] = [...($groups[$actorId] ?? []), ...$found];
            }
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
        return Option::given($decided[$taskId] ?? null)
            ->map(static fn (DecidedPriority $priority): int => $priority->priority)
            ->getOrElse($own);
    }

    /**
     * The tasks in the order they are taken: the critical ones, those of the groups, then the rest.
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

        return array_values(array_unique($inOrder));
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
