<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Projects\Commands\PrepareSessionWorkspaces\PrepareSessionWorkspacesCommand;
use App\Projects\Concerns\ResolvesProjectMounts;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Reserves the turn's container start once, with its session's workspaces prepared, before the driver owner runs it.
 */
#[Atomic]
final readonly class ReserveContainerStartHandler implements CommandHandler
{
    use ResolvesProjectMounts;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('projects')]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AgentContainerService $containers,

    ) {}

    /**
     * @return Generator<int, PrepareSessionWorkspacesCommand, mixed, void>
     */
    public function handle(ReserveContainerStartCommand $command): Generator
    {
        $session = $this->session->resolve();

        $reservable = $session->turnOf($command->turnId)->filter($this->canReserve(...));
        $driver = $this->drivers->get($session->driver_key);
        $hasNothingToReserve = $reservable->isEmpty() || ! $this->takesContainerStarts($session, $driver);

        if ($hasNothingToReserve) {
            return;
        }

        $turn = $reservable->get();

        yield new PrepareSessionWorkspacesCommand($session->id);

        $this->reserve($driver, $session, $turn);
    }

    /**
     * Reserves the turn's start with the digest of the container it gets: the session's run and its project mounts.
     */
    private function reserve(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): void
    {
        $run = $session->runFor($turn);
        $mounts = $this->projectMountsOf($session);
        $digest = $this->containers->startDigestOf($driver, $run, $turn->id, $turn->container_name, $mounts);

        $turn->reserveContainerStart($digest);
    }

    /**
     * @phpstan-assert-if-true ContainerDriver $driver
     */
    private function takesContainerStarts(AgentSession $session, AgentDriver $driver): bool
    {
        return $driver instanceof ContainerDriver && $session->isActive() && $session->departure_requested_at === null;
    }

    private function canReserve(SessionTurn $turn): bool
    {
        return $turn->status === SessionTurnStatus::Reserved && $turn->container_start_digest === null;
    }
}
