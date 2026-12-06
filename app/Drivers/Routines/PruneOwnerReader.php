<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\SourcedPredicateScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionTurn::class, [
    new SourcedPredicateScope('boundTo', new EntryValue('command.containerId'), 'string'),
])]

final readonly class PruneOwnerReader
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  SessionTurnResolver<Option<SessionTurn>>  $owner
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind, Locked]
        private AgentSessionResolver $session,

        #[Resolve(Resolve::OPTIONAL), Bind('turnKey'), Locked]
        private TurnDispatchResolver $dispatch,

        #[Resolve(Resolve::OPTIONAL), Bind('turnKey'), Locked, Scoped]
        private SessionTurnResolver $turn,

        #[Resolve(Resolve::OPTIONAL), Locked]
        private SessionTurnResolver $owner,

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
     * @return Option<SessionTurn>
     */
    public function turn(): Option
    {
        return $this->turn->resolve();
    }
}
