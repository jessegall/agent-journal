<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\ClaimTurnLaunch\ClaimTurnLaunchCommand;
use App\Agents\Commands\ConfirmTurnLaunch\ConfirmTurnLaunchCommand;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Jobs\LaunchReservedTurn;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Docker\Exceptions\MountsRefused;
use App\Drivers\DriverService;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use Illuminate\Contracts\Bus\Dispatcher;

/** Carries the turn's durable identity through driver launch and settlement. */
final readonly class TurnLaunchService
{
    public function __construct(
        private SessionDriverLock $locks,
        private JournalCommands $commands,
        private DriverService $drivers,
        private Dispatcher $jobs,
    ) {}

    public function launch(string $turnId): void
    {
        $turn = SessionTurn::findOfRequest($turnId);

        if ($turn !== null) {
            $this->locks->within($turn->session_id, fn () => $this->start($turn->id));
        }
    }

    public function queuePending(): void
    {
        foreach (SessionTurn::findReservedIds() as $turnId) {
            $this->jobs->dispatch(new LaunchReservedTurn($turnId));
        }

        foreach (SessionTurn::findUnwatchedIds() as $turnId) {
            $this->jobs->dispatch(new WatchTurn($turnId));
        }
    }

    private function start(string $turnId): void
    {
        try {
            $isClaimed = $this->commands->runAsJournal(
                CommandEntry::DriverWorker,
                'claim reserved turn',
                new ClaimTurnLaunchCommand($turnId),
            );

            if (! $isClaimed) {
                return;
            }

            $turn = SessionTurn::findById($turnId);
            $session = AgentSession::findById($turn->session_id);
            $containerId = $this->drivers->get($session->driver_key)->start($session, $turn);
        } catch (ProfileRefused|StartRefused|TerminalStartRefused|ImageBuildFailed|MountsRefused $refusal) {
            $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($turnId));

            return;
        }

        $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'confirm reserved turn',
            new ConfirmTurnLaunchCommand($turnId, $containerId),
        );
    }
}
