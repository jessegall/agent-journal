<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues a hand-out for each of the agents that can take work, the model of the least reach first, and then the one with
 * nothing to do the longest.
 */
final readonly class HandOutGoals implements Job, ShouldQueue
{
    private const int AGENTS_LIMIT = 100;

    /**
     * @param  list<string>  $actorIds  the agents that may have a goal waiting
     */
    public function __construct(public array $actorIds) {}

    /**
     * Queues one hand-out after another, so a stronger model is offered only what a cheaper one left.
     */
    public function handle(FreeAgentActorIds $free, Settings $settings, Dispatcher $jobs): void
    {
        $filters = AgentFilters::forActors($this->actorIds)->listed()->undismissed()->takingNewTasks();
        $agents = Agent::query();
        $freeIds = $free->read($filters->limit(self::AGENTS_LIMIT), $agents, static fn (Agent $agent): Agent => $agent);

        $handOuts = array_map(
            static fn (string $actorId): HandOutNextGoal => new HandOutNextGoal($actorId),
            self::cheapestFirst($freeIds, $settings),
        );

        if ($handOuts !== []) {
            $jobs->chain($handOuts)->dispatch();
        }
    }

    /**
     * The free agents with the model of the least reach first; equal ones stay in their order.
     *
     * @param  list<string>  $actorIds
     * @param  Settings  $settings
     * @return list<string>
     */
    private static function cheapestFirst(array $actorIds, Settings $settings): array
    {
        if ($actorIds === []) {
            return [];
        }

        $reaches = [];

        foreach (AgentFilters::forActors($actorIds)->limit(self::AGENTS_LIMIT)->recordsOf(Agent::query()) as $agent) {
            $reaches[$agent->actor_id] = $agent->model->reach($settings);
        }

        usort($actorIds, static fn (string $one, string $other): int => $reaches[$one] <=> $reaches[$other]);

        return $actorIds;
    }
}
