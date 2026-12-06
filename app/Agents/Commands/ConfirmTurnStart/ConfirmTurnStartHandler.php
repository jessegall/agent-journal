<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\Jobs\WatchTurn;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ConfirmTurnStartHandler implements CommandHandler
{
    public function __construct(
        private Dispatcher $jobs,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Locked]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public function handle(ConfirmTurnStartCommand $command): void
    {
        $reserved = $this->sessionTurnResolver->optionalById($command->turnId)->resolve();
        $reserved->forAll(fn (SessionTurn $turn) => $this->confirm($turn, $command->containerId));
    }

    /**
     * Runs the turn in its container while its reservation stands and its session takes turns, and watches it.
     */
    private function confirm(SessionTurn $reserved, string $containerId): void
    {
        $session = $this->agentSessionResolver->oneById($reserved->session_id)->resolve();
        $locked = $this->sessionTurnResolver->reservedWithId($reserved->id)->locked()->optional()->resolve();

        if ($locked->isEmpty() || ! $session->isTakingTurns()) {
            return;
        }

        $turn = $locked->get();
        $turn->run($containerId);
        $session->runIn($containerId);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }
}
