<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Models\Agents\AgentSession;
use App\Sessions\Enums\TurnStatus;

final readonly class WatchTurnHandler implements CommandHandler
{
    public function __construct(private Docker $docker) {}

    public function handle(WatchTurnCommand $command): bool
    {
        $session = AgentSession::findById($command->sessionId);

        if ($session->turn_status !== TurnStatus::Working || $session->container_id === null) {
            return false;
        }

        $exitCode = $this->docker->exitCodeOf($session->container_id);

        if ($exitCode === null) {
            return true;
        }

        $session->endTurn($exitCode === 0);

        return false;
    }
}
