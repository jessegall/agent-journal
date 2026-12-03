<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnLaunch;

use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\SessionTurn;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ConfirmTurnLaunchHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(ConfirmTurnLaunchCommand $command): void
    {
        $reserved = SessionTurn::findOfRequest($command->turnId);

        if ($reserved === null) {
            return;
        }

        $session = AgentSession::findLockedForUpdate($reserved->session_id);
        $turn = SessionTurn::findLockedReservation($reserved->id);

        if ($turn === null || ! $session->isActive() || $session->isDeparting()) {
            return;
        }

        $turn->run($command->containerId);
        $session->runIn($command->containerId);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }
}
