<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\AgentSession;
use Override;

/**
 * Reads when an agent worked with which program, from the sessions it has on each.
 */
final readonly class AgentSessionReader implements Contracts\AgentSessionReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isBackFromAnother(Actor $agent, string $driver): bool
    {
        $last = AgentSession::query()->forActor($agent)->lastUsedFirst()->option();

        return $last->filter(static fn (AgentSession $session): bool => $session->driver !== $driver)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastTurnOn(Actor $agent, string $driver): Option
    {
        $session = AgentSession::query()->forActor($agent)->onDriver($driver)->option();

        return $session->flatMap(static fn (AgentSession $kept): Option => Option::fromValue($kept->updated_at));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countOnImages(array $actorIds): int
    {
        return AgentSession::query()->forActorIds($actorIds)->onChosenPrograms()->count();
    }
}
