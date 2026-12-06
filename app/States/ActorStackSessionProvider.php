<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\CurrentSession;
use App\States\Contracts\Work\ActorStackSessionProvider as ActorStackSessionProviderContract;

/**
 * An agent works on the stack of the session its signed call came from; an agent acting outside a signed call has
 * none to admit.
 */
final readonly class ActorStackSessionProvider implements ActorStackSessionProviderContract
{
    private const int RUNNING_SESSIONS_READ = 20;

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
        return AgentSessionResolver::runningIdsFor($actor->id, self::RUNNING_SESSIONS_READ)->resolve();
    }
}
