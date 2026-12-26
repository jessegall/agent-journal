<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\RequestActorData;
use App\Http\Pages\Contracts\RequestActorSource;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Describes an agent who made a request.
 */
final readonly class AgentRequestActor implements RequestActorSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(Actor $actor): Option
    {
        $agent = Agent::query()->forActorId($actor->actorId())->option();

        return $agent->map(self::dataOf(...));
    }

    /**
     * The name, kind and address of the agent.
     */
    private static function dataOf(Agent $agent): RequestActorData
    {
        $kind = $agent->parent_id->isDefined() ? __('agents.request_actor.started_agent') : __('agents.request_actor.agent');

        return RequestActorData::from([
            'name' => $agent->name,
            'kind' => $kind,
            'href' => route('agents.show', $agent->id),
        ]);
    }
}
