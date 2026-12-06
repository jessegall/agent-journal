<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

#[Scoped(AgentSession::class, [new IdScope(new EntryValue('command.sessionId'))])]
final readonly class CloseTerminalTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $agentSession
     */
    public function __construct(
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private AgentSessionResolver $agentSession,
    ) {}

    /**
     * The terminal turn ends cleanly and the session waits for its next prompt; a turn of another session is left alone.
     */
    public function handle(CloseTerminalTurnCommand $command): void
    {
        $found = $this->sessionTurnResolver->withIdInSession($command->turnId, $command->sessionId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        $session = $this->agentSession->resolve();
        $turn->exit();
        $session->endTurn(true);
    }
}
