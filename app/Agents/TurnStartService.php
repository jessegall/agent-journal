<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\ClaimTurnStart\ClaimTurnStartCommand;
use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Jobs\StartReservedTurn;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Drivers\DriverService;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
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
        private SessionDriverLock $locks,
        private JournalCommands $commands,
        private DriverService $drivers,
        private Dispatcher $jobs,
    ) {}

    public function startReserved(string $turnId): void
    {
        $turn = SessionTurn::findOfRequest($turnId);

        if ($turn !== null) {
            $this->locks->within($turn->session_id, fn () => $this->start($turn->id));
        }
    }

    public function queuePending(): void
    {
        foreach (SessionTurn::resolveReservedIds() as $turnId) {
            $this->jobs->dispatch(new StartReservedTurn($turnId));
        }

        foreach (SessionTurn::resolveUnwatchedIds() as $turnId) {
            $this->jobs->dispatch(new WatchTurn($turnId));
        }
    }

    private function start(string $turnId): void
    {
        try {
            $isClaimed = $this->commands->runAsJournal(
                CommandEntry::DriverWorker,
                self::CLAIM_ENTRY,
                new ClaimTurnStartCommand($turnId),
            );

            if (! $isClaimed) {
                return;
            }

            $this->commands->runAsJournal(
                CommandEntry::DriverWorker,
                'container start reservation',
                new ReserveContainerStartCommand($turnId),
            );

            $turn = SessionTurn::findById($turnId);
            $session = AgentSession::findById($turn->session_id);
            $containerId = $this->drivers->get($session->driver_key)->start($session, $turn);
        } catch (ProfileRefused|ProjectFolderRefused|StartRefused|TerminalStartRefused $refusal) {
            $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($turnId));

            return;
        }

        $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'confirm reserved turn',
            new ConfirmTurnStartCommand($turnId, $containerId),
        );
    }
}
