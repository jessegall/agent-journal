<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\Jobs\WatchTurn;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ConfirmTurnStartHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(ConfirmTurnStartCommand $command): void
    {
        $reserved = SessionTurn::findOfRequest($command->turnId);

        if ($reserved === null) {
            return;
        }

        $session = AgentSessionResolver::forUpdate($reserved->session_id)->locked()->one()->resolve();
        $turn = SessionTurn::findLockedReservation($reserved->id);

        if ($turn === null || ! $session->isTakingTurns()) {
            return;
        }

        $turn->run($command->containerId);
        $session->runIn($command->containerId);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }
}
