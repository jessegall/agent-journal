<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Projects\Exceptions\ModelMissing;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;

final readonly class ReserveContainerStartHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentContainerService $containers,
        private SessionTokenService $tokens,
    ) {}

    public function handle(ReserveContainerStartCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId)
            ?? throw ModelMissing::for(SessionTurn::class, $command->turnId);

        $session = AgentSession::findLockedForUpdate($turn->session_id);
        $turn = SessionTurn::findLockedById($turn->id);

        if ($turn->status !== SessionTurnStatus::Reserved || $turn->container_start_digest !== null
            || ! $session->isActive() || $session->departure_requested_at !== null) {
            return;
        }

        $driver = $this->drivers->get($session->driver_key);

        if (! $driver instanceof ContainerDriver) {
            return;
        }

        $digest = $this->containers->startDigest($driver, $session, $turn);
        $turn->reserveContainerStart($digest);
        $this->tokens->admitTurn($session, $turn);
    }
}
