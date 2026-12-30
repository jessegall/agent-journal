<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues a hand-out for each free agent a task may wait for: the holder of the one task it is for, or else the agents of
 * its project. The model of the least reach comes first, and then the one with nothing to do the longest.
 */
final readonly class HandOutTasks implements Job, ShouldQueue
{
    private const int AGENTS_LIMIT = 100;

    /**
     * @param  Option<string>  $projectId  none for a task outside every project, which any agent may do
     * @param  Option<string>  $holderId  who has the task it is for; none asks every agent of the project
     */
    public function __construct(public Option $projectId = new None(), public Option $holderId = new None()) {}

    /**
     * The hand-out of one task, for who has it now or else for its project.
     */
    public static function of(Task $task): self
    {
        return new self($task->project_id->map(self::asText(...)), $task->holder_actor_id->map(self::asText(...)));
    }

    /**
     * What tells one hand-out from another: its project and who has the task.
     */
    public function key(): string
    {
        return "{$this->projectId->getOrElse('')} {$this->holderId->getOrElse('')}";
    }

    /**
     * Queues one hand-out for each agent that can take work.
     */
    public function handle(
        Settings $settings,
        AgentsApi $agents,
        FreeAgentActorIds $free,
        PresenceReader $presence,
        WorkingProjectReader $projects,
        Dispatcher $jobs,
    ): void {
        if ($settings->isOn(TasksRootState::AGENTS_CHOOSE)) {
            return;
        }

        $actorIds = $this->holderId->map(static fn (string $holderId): array => [$holderId])
            ->getOrCall(static fn (): array => self::actorIdsWithWork($presence->onlineActorIds()));

        if ($actorIds === []) {
            return;
        }

        $filters = AgentFilters::forActors($actorIds)->listed()->undismissed()->takingNewTasks();
        $handOuts = [];

        $freeIds = $agents->findMany($filters->limit(self::AGENTS_LIMIT), $free);
        $working = $this->workingProjects($projects, $freeIds);

        foreach (self::cheapestFirst($agents, $freeIds, $settings) as $actorId) {
            $isElsewhere = ! $this->projectId->isSameAs(Option::fromArraysValue($working, $actorId));

            if ($this->projectId->isDefined() && $isElsewhere) {
                continue;
            }

            $handOuts[] = new HandOutNextTask($actorId);
        }

        // One after another, so a stronger model is offered only what a cheaper one left.
        if ($handOuts !== []) {
            $jobs->chain($handOuts)->dispatch();
        }
    }

    /**
     * The free agents with the model of the least reach first; equal ones stay in their order.
     *
     * @param  AgentsApi  $agents
     * @param  list<string>  $actorIds
     * @param  Settings  $settings
     * @return list<string>
     */
    private static function cheapestFirst(AgentsApi $agents, array $actorIds, Settings $settings): array
    {
        if ($actorIds === []) {
            return [];
        }

        $reaches = [];

        foreach ($agents->findMany(AgentFilters::forActors($actorIds)->limit(self::AGENTS_LIMIT)) as $agent) {
            $reaches[$agent->actorId] = $agent->model->reach($settings);
        }

        usort($actorIds, static fn (string $one, string $other): int => $reaches[$one] <=> $reaches[$other]);

        return $actorIds;
    }

    /**
     * Those of the actors a task may wait for: all of them while an open task has no holder, else who has an open one.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private static function actorIdsWithWork(array $actorIds): array
    {
        if (Task::query()->free()->exists()) {
            return $actorIds;
        }

        $holderIds = [];

        foreach (array_chunk($actorIds, QueryLimit::RECORD_LIMIT) as $part) {
            $found = Task::query()
                ->heldByAnyOf($part)
                ->withStatuses(TaskStatus::Open)
                ->holderIds()
                ->toBase()
                ->pluck('holder_actor_id')
                ->all();

            array_push($holderIds, ...array_map(strval(...), array_values($found)));
        }

        return $holderIds;
    }

    /**
     * The projects the free agents work in.
     *
     * @param  WorkingProjectReader  $projects
     * @param  list<string>  $freeIds
     * @return array<string, string>
     */
    private function workingProjects(WorkingProjectReader $projects, array $freeIds): array
    {
        if (! $this->projectId->isDefined()) {
            return [];
        }

        return $projects->projectsOf($freeIds);
    }

    /**
     * The id as text.
     */
    private static function asText(string $id): string
    {
        return $id;
    }
}
