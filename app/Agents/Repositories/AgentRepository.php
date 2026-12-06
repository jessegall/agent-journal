<?php

declare(strict_types=1);

namespace App\Agents\Repositories;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorLabelProvider;
use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\AgentLabel;
use App\Agents\Models\Agent;
use App\Sessions\Contracts\AgentRepository as AgentRepositoryContract;

/**
 * Reads agent labels for the actor of this request: the user sees every agent, an agent only itself. Without an actor
 * it refuses before reading anything.
 */
final readonly class AgentRepository implements ActorLabelProvider, AgentRepositoryContract
{
    public function __construct(private CurrentActor $actors, private AgentInspection $inspection) {}

    /**
     * @param  array<int, string>  $ids
     * @return array<string, AgentLabel>
     */
    public function labelsFor(array $ids): array
    {
        $actor = $this->actors->actor();
        $distinct = array_unique($ids);
        $unique = array_values($distinct);
        $visible = $this->visible($unique, $actor);

        if ($visible === []) {
            return [];
        }

        return Agent::query()->whereKey($visible)->get()
            ->mapWithKeys(fn (Agent $agent) => [$agent->id => new AgentLabel($agent->id, $agent->name)])
            ->all();
    }

    /**
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array
    {
        return array_map(fn (AgentLabel $label) => $label->name, $this->labelsFor($actorIds));
    }

    /**
     * @param  list<string>  $unique
     * @return list<string>
     */
    private function visible(array $unique, ActorReference $actor): array
    {
        if ($this->inspection->seesEveryAgent()) {
            return $unique;
        }

        return array_values(array_intersect($unique, [$actor->id]));
    }
}
