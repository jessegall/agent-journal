<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;

/**
 * A class that reads its agent under a lock with the agent's restarts loaded in the same read.
 */
final readonly class LoadedAgentReader
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(
        #[Lock, Load('restarts')]
        private AgentResolver $agent,
    ) {}

    public function areRestartsLoaded(): bool
    {
        return $this->agent->resolve()->relationLoaded('restarts');
    }

    public function restartCount(): int
    {
        return $this->agent->resolve()->restarts->count();
    }
}
