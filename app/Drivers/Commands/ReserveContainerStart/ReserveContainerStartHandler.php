<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ReserveContainerStartHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentContainerService $containers,
        private SessionTokenService $tokens,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public function handle(ReserveContainerStartCommand $command): void
    {
        $refusal = ModelMissing::for(SessionTurn::class, $command->turnId);
        $turn = $this->sessionTurnResolver->ofRequest($command->turnId)->optional()->resolve()->getOrThrow($refusal);

        $session = $this->agentSessionResolver->forUpdate($turn->session_id)->one()->resolve();
        $turn = $this->sessionTurnResolver->ofId($turn->id)->locked()->one()->resolve();

        if (! $this->canReserve($turn, $session)) {
            return;
        }

        $driver = $this->drivers->get($session->driver_key);

        if (! $driver instanceof ContainerDriver) {
            return;
        }

        $this->reserve($driver, $session, $turn);
    }

    private function canReserve(SessionTurn $turn, AgentSession $session): bool
    {
        return $turn->status === SessionTurnStatus::Reserved
            && $turn->container_start_digest === null
            && $session->isActive()
            && $session->departure_requested_at === null;
    }

    private function reserve(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): void
    {
        $digest = $this->containers->startDigest($driver, $session, $turn);
        $turn->reserveContainerStart($digest);
        $this->tokens->admitTurn($session, $turn);
    }
}
