<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\AdmitTurnDispatch\AdmitTurnDispatchCommand;
use App\Agents\Commands\ClaimTurnStart\ClaimTurnStartCommand;
use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\SettleTurnDispatch\SettleTurnDispatchCommand;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Exceptions\StartRefused;
use App\Bus\AdvisoryLock;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\DriverService;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;

/**
 * Starts and settles a turn using its reserved identity.
 */
final readonly class TurnStartService
{
    /**
     * The trusted entry the journal claims a reserved turn under: it reads the session's account for its login folder.
     */
    public const string CLAIM_ENTRY = 'claim reserved turn';

    public function __construct(

        private SessionDriverLock $locks,
        private JournalCommandDispatcher $commands,
        private DriverService $drivers,
        private AdvisoryLock $requestLocks,

    ) {}

    /**
     * Starts the turn of a dispatch the dispatcher claimed, under the request's own lock so two children never start
     * one request: it is admitted, its container started and the dispatch settled.
     */
    public function dispatch(string $requestId, string $claim): void
    {
        $this->requestLocks->lock("turn-dispatch:{$requestId}", fn () => $this->startDispatched($requestId, $claim));
    }

    public function startReserved(string $requestId): void
    {
        $turn = TurnDispatchResolver::one($requestId)->resolve()->turn;

        if ($turn !== null) {
            $this->locks->within($turn->session_id, fn () => $this->start($turn));
        }
    }

    private function startDispatched(string $requestId, string $claim): void
    {
        $admit = new AdmitTurnDispatchCommand($requestId, $claim);
        $isAdmitted = $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn preparation', $admit)->get();

        if ($isAdmitted) {
            $this->startReserved($requestId);
        }

        $settle = new SettleTurnDispatchCommand($requestId, $claim);
        $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn dispatch settlement', $settle);
    }

    private function start(SessionTurn $requested): void
    {
        $turnId = $requested->id;
        $session = AgentSessionResolver::one($requested->session_id)->resolve();
        $driver = $this->drivers->get($session->driver_key);

        if ($this->isRoutineContainerDriver($driver)) {
            $driver->queueTurn($session, $requested);

            return;
        }

        try {
            $isClaimed = $this->commands->runAsJournal(
                CommandEntry::DriverWorker,
                self::CLAIM_ENTRY,
                new ClaimTurnStartCommand($session->id, $turnId),
            )->get();

            if (! $isClaimed) {
                return;
            }

            $turn = $session->turnOf($turnId)->get();
            $reserved = $turn;
            $access = AgentContainerAccess::Observe;

            if ($turn->container_start_digest === null) {
                $digest = $driver->startDigest($session, $turn);
                $reserve = new ReserveContainerStartCommand($session->id, $turnId, $digest);
                $result = $this->commands->runAsJournal(CommandEntry::DriverWorker, 'container start reservation', $reserve);
                $access = $result->get() ? AgentContainerAccess::Create : AgentContainerAccess::Observe;
                $reserved = $session->turnOf($turnId)->get();
            }

            $containerId = $driver->start($session, $reserved, $access);
            $confirm = new ConfirmTurnStartCommand($session->id, $turnId, $containerId);
            $confirmed = $this->commands->runAsJournal(CommandEntry::DriverWorker, 'confirm reserved turn', $confirm);

            if ($confirmed->get()) {
                return;
            }
        } catch (ProfileRefused|ProjectFolderRefused|StartRefused|TerminalStartRefused) {
            $this->fail($session->id, $turnId);

            return;
        }

        $this->fail($session->id, $turnId);
    }

    private function fail(string $sessionId, string $turnId): void
    {
        $failure = new FailTurnCommand($sessionId, $turnId);
        $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn failure', $failure);
    }

    /** @phpstan-assert-if-true RoutineContainerDriver $driver */
    private function isRoutineContainerDriver(AgentDriver $driver): bool
    {
        return $driver instanceof RoutineContainerDriver;
    }
}
