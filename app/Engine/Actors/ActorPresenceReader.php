<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorPresenceSource;
use App\Engine\Domains\Contracts\Journal;

/**
 * Reads whether somebody is still there to do what another one requests.
 */
final readonly class ActorPresenceReader
{
    public function __construct(private Journal $journal, private UserActorType $users) {}

    /**
     * Whether the actor is gone: no user, and an agent that was deleted or cleaned up.
     */
    public function isGone(string $actorId): bool
    {
        if ($this->users->includesAnyOf([$actorId])) {
            return false;
        }

        $presentIds = $this->journal->extensions()
            ->implementing(ActorPresenceSource::class)
            ->gather(static fn (ActorPresenceSource $source): array => $source->presentAmong([$actorId]));

        return $presentIds === [];
    }
}
