<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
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
        $sessions = AgentSession::query()->runningFor($actor->id)->oldestFirst()
            ->limit(self::RUNNING_SESSIONS_READ)
            ->pluck('id')->all();

        $ids = array_map(strval(...), $sessions);

        return array_values($ids);
    }
}
