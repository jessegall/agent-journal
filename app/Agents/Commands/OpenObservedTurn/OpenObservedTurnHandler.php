<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Resolver;

final readonly class OpenObservedTurnHandler implements CommandHandler
{
    public function __construct(
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private SessionPolicyResolver $sessionPolicyResolver,
    ) {}

    /**
     * The typed prompt's turn runs from now, its prompt handed in; a session that already runs a turn opens none.
     */
    public function handle(OpenObservedTurnCommand $command): void
    {
        $session = $this->agentSessionResolver->forUpdate($command->request->sessionId)->one()->resolve();
        $this->sessionPolicyResolver->frozenOf($command->request->sessionId)->resolve();
        $turn = SessionTurn::create($command->request);

        if ($turn === null) {
            return;
        }

        $session->startTurn();
        $turn->observePrompt();
    }
}
