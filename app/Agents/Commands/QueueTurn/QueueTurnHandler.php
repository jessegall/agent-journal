<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Drivers\Enums\WorkAdmission;
use App\Sessions\Models\TurnDispatch;

final readonly class QueueTurnHandler implements CommandHandler
{
    public function __construct(private DriverService $drivers) {}

    /**
     * Queues the turn and asks the dispatcher to start it, unless its driver holds the work for the session's own terminal.
     */
    public function handle(QueueTurnCommand $command): void
    {
        $session = AgentSession::findById($command->request->sessionId);
        $session->queueTurn();
        $admission = $this->drivers->get($session->driver_key)->workAdmission();

        if ($admission === WorkAdmission::RunByJournal) {
            TurnDispatch::create($command->request);
        }
    }
}
