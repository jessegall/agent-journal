<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopSettledSubagent;

use App\Agents\AgentStopService;
use App\Agents\Models\AgentSession;
use App\Agents\Models\SubagentJob;
use App\Agents\Models\SubagentProfileReservation;
use App\Bus\Contracts\CommandHandler;

final readonly class StopSettledSubagentHandler implements CommandHandler
{
    public function __construct(private AgentStopService $stops) {}

    /**
     * Stops the child's live session of an ended job, then marks its stop done; an open job is left alone.
     */
    public function handle(StopSettledSubagentCommand $command): void
    {
        // The job row is locked only after the stop, so no lock is held while the container stops.
        if (! SubagentJob::isSettledWithId($command->jobId)) {
            return;
        }

        $session = AgentSession::findLiveOfJob($command->jobId);

        if ($session !== null) {
            $this->stops->stop($session);
        }

        $job = SubagentJob::findLockedForUpdate($command->jobId);
        $job->finishCleanup();
        $reservation = SubagentProfileReservation::findOfJob($job->id);

        if ($reservation !== null) {
            $reservation->release();
        }
    }
}
