<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\AgentContainerHandoff;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Bus\Routines\RoutineCommandScope;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use Generator;

final readonly class ConfirmTurnStartHandler implements CommandHandler
{
    public function __construct(
        private AgentContainerHandoff $handoff,
        private RoutineCommandScope $routine,
    ) {}

    /** @return Generator<int, AfterCommit, mixed, bool> */
    public function handle(ConfirmTurnStartCommand $command): Generator
    {
        $confirmed = $this->handoff->run(
            $command->sessionId,
            $command->turnId,
            fn (SessionTurn $turn, AgentSession $session) => $this->confirm($turn, $session, $command->containerId),
        );
        $isAccepted = $confirmed !== false;

        $this->routine->recordDecision($command, $isAccepted);

        if ($confirmed instanceof WatchTurn) {
            yield AfterCommit::job($confirmed);
        }

        return $isAccepted;
    }

    private function confirm(SessionTurn $turn, AgentSession $session, string $containerId): bool|WatchTurn
    {
        if ($turn->container_id !== $containerId) {
            return false;
        }

        $status = $turn->status;

        if ($status === SessionTurnStatus::Running) {
            return true;
        }

        if ($status !== SessionTurnStatus::Reserved) {
            return false;
        }

        $turn->run($containerId);
        $session->runIn($containerId);

        return new WatchTurn($turn->session_id, $turn->id);
    }
}
