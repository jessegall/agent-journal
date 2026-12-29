<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Dto\IdleAgent;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * Reads the agents with nothing to do whose model reaches less than a given one.
 */
final readonly class CheaperAgentReader
{
    private const int AGENTS_LIMIT = 100;

    public function __construct(
        private PresenceReader $presence,
        private AgentsApi $agents,
        private FreeAgentActorIds $free,
        private WorkingProjectReader $projects,
        private Settings $settings,
    ) {}

    /**
     * Those that may take a task nobody has and reach less than the reach, the least first.
     *
     * @param  int  $reach
     * @return list<IdleAgent>
     */
    public function below(int $reach): array
    {
        $filters = AgentFilters::forActors($this->presence->onlineActorIds())
            ->listed()
            ->undismissed()
            ->takingNewTasks()
            ->withoutHandedWork()
            ->limit(self::AGENTS_LIMIT);

        $idleIds = $this->withoutStartedTask($this->agents->findMany($filters, $this->free));

        if ($idleIds === []) {
            return [];
        }

        $reaches = [];

        foreach ($this->agents->findMany(AgentFilters::forActors($idleIds)->limit(self::AGENTS_LIMIT)) as $agent) {
            $own = $agent->model->reach($this->settings);

            if ($own < $reach) {
                $reaches[$agent->actorId] = $own;
            }
        }

        if ($reaches === []) {
            return [];
        }

        asort($reaches);

        $working = $this->projects->projectsOf(array_keys($reaches));
        $cheaper = [];

        foreach ($reaches as $actorId => $own) {
            $cheaper[] = new IdleAgent($actorId, $own, Option::fromArraysValue($working, $actorId));
        }

        return $cheaper;
    }

    /**
     * Those of the actors that work on no task.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function withoutStartedTask(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $busyIds = Task::query()->withStatuses(TaskStatus::Started)->whereIn('holder_actor_id', $actorIds)
            ->holderIds()
            ->toBase()
            ->pluck('holder_actor_id')
            ->all();

        return array_values(array_diff($actorIds, $busyIds));
    }
}
