<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\Jobs\RunSession;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Drivers\Enums\WorkAdmission;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class QueueTurnHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs, private DriverService $drivers) {}

    /**
     * Queues the turn and has the journal run it, unless its driver holds the work for the session's own terminal.
     */
    public function handle(QueueTurnCommand $command): void
    {
        $session = AgentSession::findById($command->request->sessionId);
        $session->queueTurn();
        $admission = $this->drivers->get($session->driver_key)->workAdmission();

        if ($admission === WorkAdmission::RunByJournal) {
            $this->jobs->dispatch(new RunSession($command->request));
        }
    }
}
