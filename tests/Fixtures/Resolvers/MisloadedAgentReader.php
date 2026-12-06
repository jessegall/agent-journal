<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;

/**
 * A class that asks for a relationship its agent does not declare.
 */
final readonly class MisloadedAgentReader
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(
        #[Bind, Load('strangers')]
        private AgentResolver $agent,
    ) {}

    public function agentId(): string
    {
        return $this->agent->resolve()->id;
    }
}
