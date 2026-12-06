<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class OpenObservedTurnHandler implements CommandHandler
{
    public function __construct(
        #[Locked]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private SessionPolicyResolver $sessionPolicyResolver,
    ) {}

    /**
     * The typed prompt's turn runs from now, its prompt handed in; a session that already runs a turn opens none.
     */
    public function handle(OpenObservedTurnCommand $command): void
    {
        $session = $this->agentSessionResolver->oneById($command->request->sessionId)->resolve();
        $this->sessionPolicyResolver->frozenFor($command->request->sessionId)->resolve();
        $turn = SessionTurn::create($command->request);

        if ($turn === null) {
            return;
        }

        $session->startTurn();
        $turn->observePrompt();
    }
}
