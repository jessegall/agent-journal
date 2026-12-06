<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\AgentContainerHandoff;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;

final readonly class ReserveContainerStartHandler implements CommandHandler
{
    public function __construct(
        private AgentContainerHandoff $handoff,
        private SessionTokenService $tokens,
    ) {}

    public function handle(ReserveContainerStartCommand $command): bool
    {
        return $this->handoff->run(
            $command->turnId,
            fn (SessionTurn $turn, AgentSession $session) => $this->reserve($turn, $session, $command->digest),
        );
    }

    private function reserve(SessionTurn $turn, AgentSession $session, string $digest): bool
    {
        if ($turn->status !== SessionTurnStatus::Reserved || $turn->container_start_digest !== null) {
            return false;
        }

        $turn->reserveContainerStart($digest);
        $this->tokens->admitTurn($session, $turn);

        return true;
    }
}
