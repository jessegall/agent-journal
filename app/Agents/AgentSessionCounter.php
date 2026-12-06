<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\ActiveActorCounter;
use App\Actors\PresenceWindow;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * Counts the present agent sessions in one count query; two present sessions of one agent count two.
 */
final readonly class AgentSessionCounter implements ActiveActorCounter
{
    public function __construct(
        private PresenceWindow $window,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public static function type(): string
    {
        return Agent::storedType();
    }

    public function count(CarbonImmutable $observedAt): int
    {
        return $this->agentSessionResolver->presentCount($observedAt, $this->window)->resolve();
    }
}
