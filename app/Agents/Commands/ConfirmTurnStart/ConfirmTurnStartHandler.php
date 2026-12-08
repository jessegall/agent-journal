<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Runs the turn in its container while its reservation stands and its session takes turns, and watches it.
 */
final readonly class ConfirmTurnStartHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(ConfirmTurnStartCommand $command): Generator
    {
        $session = $this->session->resolve();

        $reserved = $session->turnOf($command->turnId)->filter(static fn (SessionTurn $turn) => $turn->isReserved());

        if ($reserved->isEmpty() || ! $session->isTakingTurns()) {
            return;
        }

        $turn = $reserved->get();

        $containerId = $command->containerId;

        $turn->run($containerId);
        $session->runIn($containerId);

        yield AfterCommit::job(new WatchTurn($turn->session_id, $turn->id));
    }
}
