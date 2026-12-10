<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Contracts\CurrentSession;
use App\Deprecated\States\Contracts\Work\ActorStackSessionProvider as ActorStackSessionProviderContract;

/**
 * An agent works on the stack of the session its signed call came from; an agent acting outside a signed call has
 * none to admit.
 *
 * @deprecated
 */
final readonly class ActorStackSessionProvider implements ActorStackSessionProviderContract
{
    public function __construct(private CurrentSession $session) {}

    /**
     * @return list<string>
     */
    public function sessionsAllowedToStart(): array
    {
        if ($this->session->hasSession()) {
            return [$this->session->sessionId()];
        }

        return [];
    }

    public function sessionsOf(ActorReference $actor): array
    {
        $agent = AgentResolver::option($actor->id)->resolve();

        return $agent->map(static fn (Agent $found) => $found->runningSessionIds())->getOrElse([]);
    }
}
