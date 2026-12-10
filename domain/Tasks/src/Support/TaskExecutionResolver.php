<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\ActorReference;
use App\Agents\Models\AgentFocus;
use App\Resolvers\Actors\ActorNameResolver;
use App\Support\ActorNameRegistry;
use App\Support\Resolver\AbstractResolver;
use Domain\Tasks\Dtos\TaskExecution;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The execution summary of a page of tasks, keyed by task id, with every agent label read in one batch: no read
 * per task; null for a task never started.
 *
 * @extends AbstractResolver<array<string, TaskExecution|null>>
 *
 * @deprecated
 */
#[Scoped]
final class TaskExecutionResolver extends AbstractResolver
{
    /**
     * @param  Collection<int, Task>  $tasks
     * @param  array<string, TaskRun>  $runs  the current run of each started task, keyed by task id
     */
    public function __construct(
        private readonly Collection $tasks,
        private readonly array $runs,
    ) {}

    /**
     * The resolver of these tasks' executions.
     *
     * @param  Collection<int, Task>  $tasks
     * @param  array<string, TaskRun>  $runs  the current run of each started task, keyed by task id
     */
    public static function of(Collection $tasks, array $runs): self
    {
        return self::construct(tasks: $tasks, runs: $runs);
    }

    /**
     * @return array<string, TaskExecution|null>
     */
    protected function resolveValue(): array
    {
        $tasks = $this->tasks;
        $runs = $this->runs;
        $startedTasks = $tasks->filter(fn (Task $task) => array_key_exists($task->id, $runs));
        $holders = self::holdersOf($startedTasks);

        $runners = array_map(fn (TaskRun $run) => $holders[$run->task_id] ?? $run->starter, $runs);

        $focusingAgents = self::focusingAgentsOf($tasks);

        $labels = $this->labelsOf($runners, $focusingAgents);

        return $this->executionsFor($tasks, $labels, $holders, $runners, $focusingAgents);
    }

    /**
     * @param  array<string, ActorReference>  $focusingAgents
     */
    private static function executionOf(
        Task $task,
        ActorReference $runner,
        ActorNameRegistry $labels,
        bool $isHeld,
        array $focusingAgents,
    ): TaskExecution {
        $focusingAgent = Option::fromArraysValue($focusingAgents, $task->focusIdentity()->reference());

        return $task->executionBy($runner, $labels, $isHeld, $focusingAgent);
    }

    /**
     * @param  array<string, ActorReference>  $holders
     * @param  array<string, ActorReference>  $focusingAgents
     */
    private function execution(
        ActorReference|null $runner,
        Task $task,
        ActorNameRegistry $labels,
        array $holders,
        array $focusingAgents,
    ): TaskExecution|null {
        if ($runner === null) {
            return null;
        }

        return self::executionOf($task, $runner, $labels, isset($holders[$task->id]), $focusingAgents);
    }

    /**
     * @param  array<string, ActorReference>  $runners
     * @param  array<string, ActorReference>  $focusingAgents
     */
    private function labelsOf(array $runners, array $focusingAgents): ActorNameRegistry
    {
        $actors = [
            ...array_values($runners),
            ...array_values($focusingAgents),
        ];

        return ActorNameResolver::of($actors)->resolve();
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @param  array<string, ActorReference>  $holders
     * @param  array<string, ActorReference>  $runners
     * @param  array<string, ActorReference>  $focusingAgents
     * @return array<string, TaskExecution|null>
     */
    private function executionsFor(
        Collection $tasks,
        ActorNameRegistry $labels,
        array $holders,
        array $runners,
        array $focusingAgents,
    ): array {
        $executions = [];

        foreach ($tasks as $task) {
            $runner = $runners[$task->id] ?? null;

            $executions[$task->id] = $this->execution($runner, $task, $labels, $holders, $focusingAgents);
        }

        return $executions;
    }

    /**
     * The actor each task is assigned to, keyed by task id; a task nobody holds, or an inbox holds, is left out.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, ActorReference>
     */
    private static function holdersOf(Collection $tasks): array
    {
        $records = EloquentCollection::make($tasks->all());
        $records->loadMissing('assignment');
        $holders = [];

        foreach ($tasks as $task) {
            foreach ($task->holder() as $holder) {
                $holders[$task->id] = $holder;
            }
        }

        return $holders;
    }

    /**
     * The agent focusing on each task, keyed by the task's reference; a task in no focus is left out.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<string, ActorReference>
     */
    private static function focusingAgentsOf(Collection $tasks): array
    {
        $records = EloquentCollection::make($tasks->all());
        $records->loadMissing('agentFocuses');
        $focuses = $records->flatMap(static fn (Task $task) => $task->agentFocuses);

        return $focuses->mapWithKeys(self::focusingAgentOf(...))->all();
    }

    /**
     * @return array<string, ActorReference>
     */
    private static function focusingAgentOf(AgentFocus $focus): array
    {
        return [$focus->record->reference() => $focus->focusing_agent];
    }
}
