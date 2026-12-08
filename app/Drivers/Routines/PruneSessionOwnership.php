<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

final readonly class PruneSessionOwnership
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     * @param  AgentSessionResolver<Option<AgentSession>>  $owner
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Lock]
        private AgentSessionResolver $session,

        #[Optional, Bind('turnKey'), Lock]
        private TurnDispatchResolver $dispatch,

        #[Optional, Lock, Scoped(AgentSessionResolver::WITH_TURN_BOUND_TO)]
        private AgentSessionResolver $owner,

    ) {}

    public function hasLiveSession(): bool
    {
        $session = $this->session->resolve()->getOrElse(null);

        return $session !== null && $session->isActive();
    }

    public function hasPendingDispatch(): bool
    {
        $dispatch = $this->dispatch->resolve()->getOrElse(null);

        return $dispatch !== null && $dispatch->due_at !== null;
    }

    public function hasBoundOwner(): bool
    {
        return $this->owner->exists();
    }

    /**
     * The live session's turn of that id, none when the session or its turn is gone.
     *
     * @return Option<SessionTurn>
     */
    public function turnOf(string $turnId): Option
    {
        return $this->session->resolve()->flatMap(static fn (AgentSession $session) => $session->turnOf($turnId));
    }
}
