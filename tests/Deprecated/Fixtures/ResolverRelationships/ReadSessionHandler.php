<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverRelationships;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionSwitch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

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
