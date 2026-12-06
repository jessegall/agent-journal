<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Factories;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Contracts\RecordResolver;

/**
 * Makes the resolver of the agent a session belongs to, for #[Resolver(factory: FromSessionAgent::class)] on a resolver
 * made from a session.
 */
final readonly class FromSessionAgent
{
    /**
     * @return AgentResolver<Agent> & RecordResolver<Agent>
     */
    public function __invoke(AgentSession $session): AgentResolver&RecordResolver
    {
        return AgentResolver::oneById($session->agent_id);
    }
}
