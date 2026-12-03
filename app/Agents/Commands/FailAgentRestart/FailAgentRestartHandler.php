<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;

final readonly class FailAgentRestartHandler implements CommandHandler
{
    public function handle(FailAgentRestartCommand $command): void
    {
        $restart = AgentRestart::findLocked($command->restartId);

        if ($restart->stage->isOpen()) {
            $restart->fail($command->reason);
        }
    }
}
