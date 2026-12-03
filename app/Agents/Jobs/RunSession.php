<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\PrepareAgentTurn\PrepareAgentTurnCommand;
use App\Agents\TurnLaunchService;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * One run of an agent's live session, queued once the change that asked for it commits, so building the driver's image
 * and starting its container never hold a request.
 */
final class RunSession implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * How long a request waits before it asks again while the session's live turn goes on.
     */
    private const int SECONDS_BEHIND_LIVE_TURN = 10;

    /**
     * A run is tried once: a retry would send the agent its prompt again, after its messages were given up on.
     */
    public int $tries = 1;

    public function __construct(public readonly TurnRequest $request) {}

    public function handle(JournalCommands $commands, Dispatcher $jobs, TurnLaunchService $launches): void
    {
        $request = $this->request;
        $admission = $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'turn preparation',
            new PrepareAgentTurnCommand($request),
        );

        if ($admission === TurnAdmission::Busy) {
            $jobs->dispatch(new self($request)->delay(self::SECONDS_BEHIND_LIVE_TURN));

            return;
        }

        if ($admission === TurnAdmission::Admitted) {
            $launches->launch($request->id);
        }
    }
}
