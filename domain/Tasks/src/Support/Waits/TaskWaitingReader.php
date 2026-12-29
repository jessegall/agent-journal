<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use App\Http\Support\ViewerTimeZone;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Dto\TaskWaitLine;
use Domain\Tasks\Dto\TaskWaitTarget;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Collection;

/**
 * Says why each task waits: what a blocked one waits for, and why nobody gets an open one. It shares the holds and the
 * rules the ladder of the next task goes by.
 */
#[Scoped]
final class TaskWaitingReader
{
    /**
     * The most agents looked at for one that is online in a project.
     */
    private const int AGENTS_LIMIT = 100;

    public function __construct(
        private readonly TaskWaitSources $sources,
        private readonly Journal $journal,
        private readonly AgentsApi $agents,
        private readonly PresenceReader $presence,
        private readonly WorkingProjectReader $projects,
        private readonly Settings $settings,
        private readonly ViewerTimeZone $zone,
    ) {}

    /**
     * Gives each of the tasks its lines, read together.
     *
     * @param  Eloquent\Collection<int, Task>  $tasks
     */
    public function load(Eloquent\Collection $tasks): void
    {
        $lines = $this->linesOf($tasks->toBase());

        foreach ($tasks as $task) {
            $task->withWaitLines($lines[$task->id]);
        }
    }

    /**
     * Gives one task its lines.
     */
    public function loadOne(Task $task): void
    {
        $lines = $this->linesOf(new Collection([$task]));

        $task->withWaitLines($lines[$task->id]);
    }

    /**
     * Why each of the tasks waits, by its id; a task that waits for nothing has none.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, list<TaskWaitLine>>
     */
    public function linesOf(Collection $tasks): array
    {
        $none = array_fill_keys($tasks->pluck('id')->values()->all(), []);

        return [...$none, ...$this->blockedLines($tasks), ...$this->openLines($tasks)];
    }

    /**
     * The lines of the blocked ones; one that waits for nothing and has no assignee needs one.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, list<TaskWaitLine>>
     */
    private function blockedLines(Collection $tasks): array
    {
        $blockedIds = $tasks->filter(static fn (Task $task): bool => $task->status === TaskStatus::Blocked)
            ->pluck('id')
            ->values()
            ->all();

        if ($blockedIds === []) {
            return [];
        }

        $waits = Task::query()->whereKey($blockedIds)->with('waits')->get()
            ->flatMap(static fn (Task $blocked): Collection => $blocked->unmetWaits());

        $targets = $this->targetsOf($waits);
        $lines = array_fill_keys($blockedIds, []);

        foreach ($waits as $wait) {
            foreach ($this->lineOf($wait, $targets) as $line) {
                $lines[$wait->task_id][] = $line;
            }
        }

        $heldIds = $tasks->filter(static fn (Task $task): bool => $task->holder_actor_id->isDefined())->pluck('id');

        foreach ($lines as $taskId => $found) {
            if ($found === [] && ! $heldIds->contains($taskId)) {
                $lines[$taskId] = [new TaskWaitLine(__('tasks.holder.needed'))];
            }
        }

        return $lines;
    }

    /**
     * What the screens say about one wait; none for a record that is gone.
     *
     * @param  TaskWait  $wait
     * @param  array<string, TaskWaitTarget>  $targets
     * @return Option<TaskWaitLine>
     */
    private function lineOf(TaskWait $wait, array $targets): Option
    {
        if ($wait->type === TaskWaitTypes::TIME) {
            return $wait->value->map(function (string $value) use ($wait): TaskWaitLine {
                $time = $this->zone->timeOf(CarbonImmutable::parse($value))->format('j M H:i');

                return new TaskWaitLine(__('tasks.waits.time.line', ['time' => $time]), waitId: new Some($wait->id));
            });
        }

        if ($wait->type === TaskWaitTypes::CHECK) {
            $text = $wait->problem
                ->map(static fn (string $reason): string => __('tasks.waits.check.problem', ['reason' => $reason]))
                ->getOrElse(__('tasks.waits.check.line'));

            return new Some(new TaskWaitLine($text, waitId: new Some($wait->id)));
        }

        $target = Option::fromArraysValue($targets, "{$wait->type}:{$wait->subject_id}");

        return $target->map(static fn (TaskWaitTarget $found): TaskWaitLine => new TaskWaitLine(
            $found->line,
            $found->address,
            new Some($wait->id),
            $found->userStep,
        ));
    }

    /**
     * The records the waits name, read once for each type.
     *
     * @param  Collection<int, TaskWait>  $waits
     * @return array<string, TaskWaitTarget>
     */
    private function targetsOf(Collection $waits): array
    {
        $targets = [];

        foreach ($waits->groupBy('type') as $type => $ofType) {
            foreach ($this->sources->of((string) $type) as $source) {
                foreach ($source->targets($ofType->pluck('subject_id')->values()->all()) as $subjectId => $target) {
                    $targets["{$type}:{$subjectId}"] = $target;
                }
            }
        }

        return $targets;
    }

    /**
     * Why nobody gets each open task that waits for a reason.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, list<TaskWaitLine>>
     */
    private function openLines(Collection $tasks): array
    {
        $open = $tasks->filter(static fn (Task $task): bool => $task->status === TaskStatus::Open);
        $lines = [];

        if ($open->isEmpty()) {
            return $lines;
        }

        $openIds = $open->pluck('id')->values()->all();
        $held = [];

        foreach ($this->journal->extensions()->implementing(TaskStartGuard::class)->make() as $guard) {
            foreach ($guard->heldIds($openIds) as $heldId) {
                foreach ($guard->holdOf($heldId) as $hold) {
                    $held[$heldId] = $hold->waitLine->getOrElse($hold->reason);
                }
            }
        }

        $holderIds = $open->flatMap(static fn (Task $task): array => [...$task->holder_actor_id])
            ->unique()
            ->values()
            ->all();

        $agentIds = $this->listedAgentIds($holderIds);
        $online = $this->listedAgentIds($this->presence->onlineActorIds());
        $projectIds = $this->projectIdsOf($online);
        $refusing = $this->refusingAmong($agentIds);
        $reaches = $this->reachesAmong($open, $online);

        foreach ($open as $task) {
            $isOfUser = $task->holder_actor_id->filter(static fn (string $id): bool => ! in_array($id, $agentIds, true));

            if ($isOfUser->isDefined()) {
                continue;
            }

            $isRefused = $task->holder_actor_id->filter(self::isAmong(?, $refusing))->isDefined();
            $isTooHard = self::isTooHard($task, $reaches);

            foreach ($this->reasonOf($task, $held, $projectIds, $online !== [], $isRefused, $isTooHard) as $reason) {
                $lines[$task->id] = [new TaskWaitLine($reason)];
            }
        }

        return $lines;
    }

    /**
     * The reason nobody gets the open task; none when one can take it.
     *
     * @param  Task  $task
     * @param  array<string, string>  $held
     * @param  array<string, true>  $projectIds  the projects with an agent online
     * @param  bool  $isAnyoneOnline
     * @param  bool  $isRefused  whether the agent that has it takes no new tasks
     * @param  bool  $isTooHard  whether no agent online has a model that reaches it
     * @return Option<string>
     */
    private function reasonOf(
        Task $task,
        array $held,
        array $projectIds,
        bool $isAnyoneOnline,
        bool $isRefused,
        bool $isTooHard,
    ): Option {
        $reason = match (true) {
            $task->holding === TaskHolding::Lost => new Some(__('tasks.holder.needed')),
            $task->start === TaskStart::ByChoice => new Some(__('tasks.waits.by_hand')),
            $task->place === TaskPlace::Unknown => new Some(__('tasks.project.none')),
            default => Option::fromArraysValue($held, $task->id)
                ->orElse(Option::when($isRefused, __('tasks.waits.takes_no_new'))),
        };

        $isAnyoneThere = $task->project_id->map(static fn (string $id): bool => isset($projectIds[$id]))
            ->getOrElse($isAnyoneOnline);

        return $reason
            ->orElse(Option::when(! $isAnyoneThere, __('tasks.waits.no_agent')))
            ->orElse(Option::when($isTooHard, __('tasks.waits.stronger_model')));
    }

    /**
     * Those of the actors that are agents that can be given work.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function listedAgentIds(array $actorIds): array
    {
        $filters = AgentFilters::forActors($actorIds)->listed()->undismissed()->limit(self::AGENTS_LIMIT);

        return $this->agents->findMany($filters)->pluck('actorId')->values()->all();
    }

    /**
     * How hard a task each agent online that may take one nobody has reaches, with the project it works in; empty while
     * no task is nobody's.
     *
     * @param  Collection<int, Task>  $open
     * @param  list<string>  $online
     * @return list<array{reach: int, projectId: Option<string>}>
     */
    private function reachesAmong(Collection $open, array $online): array
    {
        if ($online === [] || ! $open->contains(self::isFree(...))) {
            return [];
        }

        $filters = AgentFilters::forActors($this->presence->onlineActorIds())
            ->listed()
            ->undismissed()
            ->takingNewTasks()
            ->withoutHandedWork()
            ->limit(self::AGENTS_LIMIT);

        $reaches = [];

        $agents = $this->agents->findMany($filters);
        $working = $this->projects->projectsOf($agents->pluck('actorId')->values()->all());

        foreach ($agents as $agent) {
            $reaches[] = [
                'reach' => $agent->model->reach($this->settings),
                'projectId' => Option::fromArraysValue($working, $agent->actorId),
            ];
        }

        return $reaches;
    }

    /**
     * Whether nobody has the task.
     */
    private static function isFree(Task $task): bool
    {
        return $task->holder_actor_id->isEmpty();
    }

    /**
     * Whether the task is nobody's and harder than every model that could take it reaches.
     *
     * @param  Task  $task
     * @param  list<array{reach: int, projectId: Option<string>}>  $reaches
     * @return bool
     */
    private static function isTooHard(Task $task, array $reaches): bool
    {
        if (! self::isFree($task)) {
            return false;
        }

        $complexity = $task->complexity->getOrElse(TaskComplexity::Normal->value);

        return ! array_any($reaches, static fn (array $one): bool => $one['reach'] >= $complexity
            && ($task->project_id->isEmpty() || $task->project_id->isSameAs($one['projectId'])));
    }

    /**
     * Whether the actor is one of those.
     *
     * @param  string  $actorId
     * @param  list<string>  $actorIds
     * @return bool
     */
    private static function isAmong(string $actorId, array $actorIds): bool
    {
        return in_array($actorId, $actorIds, true);
    }

    /**
     * Those of the agents that take no new tasks.
     *
     * @param  list<string>  $agentIds
     * @return list<string>
     */
    private function refusingAmong(array $agentIds): array
    {
        if ($agentIds === []) {
            return [];
        }

        $filters = AgentFilters::forActors($agentIds)->takingNoNewTasks()->limit(self::AGENTS_LIMIT);

        return $this->agents->findMany($filters)->pluck('actorId')->values()->all();
    }

    /**
     * The projects the agents work in, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return array<string, true>
     */
    private function projectIdsOf(array $actorIds): array
    {
        return array_fill_keys(array_values($this->projects->projectsOf($actorIds)), true);
    }
}
