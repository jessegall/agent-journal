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
use App\Bus\Contracts\AdvisoryLock;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Drivers\DriverControlClient;
use App\Drivers\DriverService;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Data\TurnFailure;
use App\Sessions\Enums\TurnFailureCategory;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;

/**
 * Starts and settles a turn using its reserved identity.
 *
 * @deprecated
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
        private DriverControlClient $keptDrivers,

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
        $isAdmitted = $this->commands->run('turn preparation', $admit)->get();

        if ($isAdmitted) {
            $this->startReserved($requestId);
        }

        $settle = new SettleTurnDispatchCommand($requestId, $claim);
        $this->commands->run('turn dispatch settlement', $settle);
    }

    private function start(SessionTurn $requested): void
    {
        $sessionId = $requested->session_id;
        $turnId = $requested->id;

        try {
            $isClaimed = $this->commands->run(self::CLAIM_ENTRY, new ClaimTurnStartCommand($sessionId, $turnId))->get();

            if (! $isClaimed) {
                return;
            }

            $this->commands->run('container start reservation', new ReserveContainerStartCommand($sessionId, $turnId));

            $confirm = $this->startedRun($sessionId, $turnId);
        } catch (ProfileRefused|ProjectFolderRefused|StartRefused|TerminalStartRefused $refused) {
            $failure = self::failureOf($refused);
            $this->commands->run('turn failure', new FailTurnCommand($sessionId, $turnId, $failure));

            return;
        }

        $this->commands->run('confirm reserved turn', $confirm);
    }

    /**
     * Runs the reserved turn in the running generation of its session's driver, through the driver owner; a terminal
     * driver starts its runs only in its own terminal, never from the journal.
     *
     * @throws ProfileRefused|ProjectFolderRefused|StartRefused|TerminalStartRefused
     */
    private function startedRun(string $sessionId, string $turnId): ConfirmTurnStartCommand
    {
        $session = AgentSessionResolver::one($sessionId)->resolve();
        $driverKey = $session->driver_key;

        if (! $this->drivers->hasContainerDriver($driverKey)) {
            throw TerminalStartRefused::forDriver($this->drivers->get($driverKey));
        }

        $submission = $this->keptDrivers->submit($sessionId, $turnId);

        return new ConfirmTurnStartCommand($sessionId, $turnId, $submission->containerId, $submission->generation);
    }

    /**
     * Why a turn whose start was refused failed: the refusal's own failure, or the journal's refusal to start it.
     */
    private static function failureOf(
        ProfileRefused|ProjectFolderRefused|StartRefused|TerminalStartRefused $refused,
    ): TurnFailure {
        if ($refused instanceof StartRefused) {
            return $refused->failure();
        }

        return TurnFailure::of(TurnFailureCategory::StartRefused, $refused->getMessage());
    }
}
