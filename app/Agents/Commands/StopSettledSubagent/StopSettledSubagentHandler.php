<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopSettledSubagent;

use App\Agents\AgentStopService;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentJob;

final readonly class StopSettledSubagentHandler implements CommandHandler
{
    public function __construct(private AgentStopService $stops) {}

    public function handle(StopSettledSubagentCommand $command): void
    {
        $session = AgentSession::findLiveOfJob($command->jobId);

        if ($session !== null && SubagentJob::findLockedForUpdate($command->jobId)->isSettled()) {
            $this->stops->stop($session);
        }
    }
}
