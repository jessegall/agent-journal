<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Agents\AgentRunService;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Models\Agents\AgentSession;

final readonly class RunSessionHandler implements CommandHandler
{
    public function __construct(private AgentRunService $runs, private Docker $docker) {}

    public function handle(RunSessionCommand $command): void
    {
        $session = AgentSession::findLiveOf($command->agentId);

        if ($session === null || $this->isRunning($session)) {
            return;
        }

        $this->runs->run($session, $command->prompt);
    }

    private function isRunning(AgentSession $session): bool
    {
        return $session->container_id !== null && $this->docker->isRunning($session->container_id);
    }
}
