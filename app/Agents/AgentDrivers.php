<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\AgentDrivers as AgentDriversContract;
use App\Agents\Models\Agent;
use App\Support\ActorReference;

/**
 * The last driver each agent ran, as the roster of agents shows it.
 */
final readonly class AgentDrivers implements AgentDriversContract
{
    /**
     * @param  list<ActorReference>  $actors
     * @return array<string, string> the last driver of each agent, keyed by its actor key
     */
    public function driversOf(array $actors): array
    {
        $agentActors = array_filter($actors, fn (ActorReference $actor) => $actor->isAgent());
        $agentIds = array_values(array_map(fn (ActorReference $actor) => $actor->id, $agentActors));

        $drivers = [];

        $agents = Agent::query()->whereKey($agentIds)->withLatestSession()->limit(count($agentIds))->get();

        foreach ($agents as $agent) {
            $driver = $agent->latestSession?->driver_key;

            if ($driver !== null) {
                $drivers[Agent::storedType().':'.$agent->id] = $driver;
            }
        }

        return $drivers;
    }
}
