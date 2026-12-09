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
use App\Projects\Project\ProjectExportCatalogue;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Reserves the turn's container start once and makes the turn's token the session's credential before Docker starts it.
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
        private TurnTokenFactory $tokens,
        private ProjectExportCatalogue $exports,

    ) {}

    /**
     * @return Generator<int, PrepareSessionWorkspacesCommand|ReplaceSessionTokenCommand, mixed, void>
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

        if (! $this->keepsItsToken($session)) {
            yield new ReplaceSessionTokenCommand($session->id, $this->tokenDigestOf($turn));
        }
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
     * Whether the session's driver keeps its provider across turns, so its container keeps the token its generation
     * started with; the driver owner hands each new generation its own.
     */
    private function keepsItsToken(AgentSession $session): bool
    {
        return $this->drivers->keptProtocolOf($session->driver_key)->isDefined();
    }

    /**
     * The digest of the token the turn's container is given.
     */
    private function tokenDigestOf(SessionTurn $turn): string
    {
        $token = $this->tokens->make($turn->asResource());

        return SessionToken::digestOf($token);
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
