<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\Jobs\WatchTurn;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ConfirmTurnStartHandler implements CommandHandler
{
    public function __construct(
        private Dispatcher $jobs,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public function handle(ConfirmTurnStartCommand $command): void
    {
        $found = $this->sessionTurnResolver->ofRequest($command->turnId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $reserved = $found->get();

        $session = $this->agentSessionResolver->forUpdate($reserved->session_id)->one()->resolve();
        $foundTurn = $this->sessionTurnResolver->reservation($reserved->id)->locked()->optional()->resolve();

        if ($foundTurn->isEmpty()) {
            return;
        }

        $turn = $foundTurn->get();

        if (! $session->isTakingTurns()) {
            return;
        }

        $turn->run($command->containerId);
        $session->runIn($command->containerId);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }
}
