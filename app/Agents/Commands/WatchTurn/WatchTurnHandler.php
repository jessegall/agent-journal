<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Models\Agents\AgentSession;
use App\Models\Sessions\SessionTurn;
use App\Sessions\Enums\SessionTurnStatus;

/**
 * Settles this very turn when its container exits, never another: a later turn of the session is its own.
 */
final readonly class WatchTurnHandler implements CommandHandler
{
    public function __construct(private Docker $docker) {}

    public function handle(WatchTurnCommand $command): bool
    {
        $turn = SessionTurn::findOfRequest($command->turnId);

        if ($turn === null || $turn->status !== SessionTurnStatus::Running || $turn->container_id === null) {
            return false;
        }

        $exitCode = $this->docker->exitCodeOf($turn->container_id);

        if ($exitCode === null) {
            return true;
        }

        $turn->exit();
        AgentSession::endTurnOf($turn->session_id, $exitCode === 0);

        return false;
    }
}
