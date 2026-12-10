<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * A class the container builds itself, reading its unretired agents with their restarts and the first agent.
 */
final readonly class ContainerBuiltAgentReader
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     * @param  AgentResolver<Option<Agent>>  $firstAgent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('restarts')]
        private AgentResolver $agents,

        #[Optional]
        private AgentResolver $firstAgent,

    ) {}

    /**
     * The names of the unretired agents whose restarts came in the same read.
     *
     * @return list<string>
     */
    public function loadedNames(): array
    {
        $loaded = $this->agents->resolve()->filter(static fn (Agent $agent) => $agent->relationLoaded('restarts'));

        return [...$loaded->map(static fn (Agent $agent) => $agent->name)->values()];
    }

    public function hasFirstAgent(): bool
    {
        return $this->firstAgent->resolve()->isDefined();
    }
}
