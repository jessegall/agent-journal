<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Docker\Contracts\DockerService as Docker;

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

        if ($exitCode === 0) {
            AgentSession::endTurnOf($turn->session_id, true);

            return false;
        }

        AgentSession::failTurnOf($turn->session_id, self::lastLineOf($this->docker->outputOf($turn->container_id)));

        return false;
    }

    /**
     * The last line the driver printed, the one that says why it stopped; a driver that printed nothing gets the exit.
     */
    private static function lastLineOf(string $output): string
    {
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $output)), fn (string $line) => $line !== ''));

        if ($lines === []) {
            return 'The agent stopped without saying why.';
        }

        return $lines[count($lines) - 1];
    }
}
