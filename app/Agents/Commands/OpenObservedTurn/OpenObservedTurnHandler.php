<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentSession::class, [
    new IdScope(new EntryValue('command.request.sessionId')),
])]

// ----------[ Class ]----------

final readonly class OpenObservedTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        #[Resolver]
        private SessionPolicyResolver $sessionPolicyResolver,

    ) {}

    /**
     * The typed prompt's turn runs from now, its prompt handed in; a session that already runs a turn opens none.
     */
    public function handle(OpenObservedTurnCommand $command): void
    {
        $session = $this->session->resolve();
        $this->sessionPolicyResolver->frozenFor($command->request->sessionId)->resolve();
        $turn = SessionTurn::create($command->request);

        if ($turn === null) {
            return;
        }

        $session->startTurn();
        $turn->observePrompt();
    }
}
