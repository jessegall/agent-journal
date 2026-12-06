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
use App\Agents\Jobs\WatchTurn;
use App\Bus\AdvisoryLock;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\DriverService;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Bus\Dispatcher;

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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionTurnResolver $turn,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private SessionDriverLock $locks,
        private JournalCommandDispatcher $commands,
        private DriverService $drivers,
        private Dispatcher $jobs,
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

    public function startReserved(string $turnId): void
    {
        $found = $this->turn->option($turnId)->resolve();

        if ($found->isDefined()) {
            $turn = $found->get();
            $this->locks->within($turn->session_id, fn () => $this->start($turn));
        }
    }

    /**
     * Watches again every running turn whose watch stopped, such as after a restart.
     */
    public function queueUnwatched(): void
    {
        foreach ($this->turn->unwatchedIds()->resolve() as $turnId) {
            $this->jobs->dispatch(new WatchTurn($turnId));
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
        $session = $this->session->one($requested->session_id)->resolve();
        $driver = $this->drivers->get($session->driver_key);

        if ($driver instanceof RoutineContainerDriver) {
            $driver->queueTurn($session, $requested);

            return;
        }

        try {
            $isClaimed = $this->commands->runAsJournal(
                CommandEntry::DriverWorker,
                self::CLAIM_ENTRY,
                new ClaimTurnStartCommand($turnId),
            )->get();

            if (! $isClaimed) {
                return;
            }

            $turn = $this->turn->one($turnId)->resolve();
            $reserved = $turn;
            $access = AgentContainerAccess::Observe;

            if ($turn->container_start_digest === null) {
                $digest = $driver->startDigest($session, $turn);
                $reserve = new ReserveContainerStartCommand($turnId, $digest);
                $result = $this->commands->runAsJournal(CommandEntry::DriverWorker, 'container start reservation', $reserve);
                $access = $result->get() ? AgentContainerAccess::Create : AgentContainerAccess::Observe;
                $reserved = $this->turn->one($turnId)->resolve();
            }

            $containerId = $driver->start($session, $reserved, $access);
            $confirm = new ConfirmTurnStartCommand($turnId, $containerId);
            $confirmed = $this->commands->runAsJournal(CommandEntry::DriverWorker, 'confirm reserved turn', $confirm);

            if ($confirmed->get()) {
                return;
            }
        } catch (ProfileRefused|ProjectFolderRefused|StartRefused|TerminalStartRefused) {
            $this->fail($turnId);

            return;
        }

        $this->fail($turnId);
    }

    private function fail(string $turnId): void
    {
        $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($turnId));
    }
}
