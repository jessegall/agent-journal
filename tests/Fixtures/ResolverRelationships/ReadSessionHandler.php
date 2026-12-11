<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverRelationships;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Models\SessionSwitch;
use App\Support\Resolver\Attributes\Bind;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;

final readonly class ReadSessionHandler
{
    /** @param AgentSessionResolver<AgentSession> $session */
    public function __construct(
        #[Bind, Lock, Load('sessionToken')]
        private AgentSessionResolver $session,
    ) {}

    public function name(string $sessionId): string
    {
        $session = $this->session->resolve();
        $agent = $session->agent()->firstOrFail();

        return $this->nameOf($session, $agent);
    }

    private function nameOf(AgentSession $session, Agent $agent): string
    {
        return $agent->name;
    }

    public function switch(string $sessionId): SessionSwitch|null
    {
        $session = $this->session->resolve();
        $switch = $session->switch()->first();

        return $switch;
    }

    public function requireSwitch(string $sessionId): SessionSwitch
    {
        $session = $this->session->resolve();
        $switch = $session->switch()->firstOrFail();

        return $switch;
    }
}
