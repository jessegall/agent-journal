<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\PrepareAgentTurn\PrepareAgentTurnCommand;
use App\Agents\Commands\RunSession\RunSessionCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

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

    /** One retry can finish an interrupted reservation without sending the prompt twice. */
    public int $tries = 2;

    public function __construct(public readonly TurnRequest $request) {}

    /**
     * Binds the request to the agent's running session, admits it and runs it; a request behind the session's live
     * turn asks again shortly instead of being dropped. A run that fails gives up on the messages it was to deliver,
     * so their senders see it and can send them again.
     */
    public function handle(JournalCommands $commands, Dispatcher $jobs): void
    {
        $request = $this->request;

        try {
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
                $commands->runAsJournal(
                    CommandEntry::DriverWorker,
                    'container start reservation',
                    new ReserveContainerStartCommand($request->id),
                );
                $commands->runAsJournal(
                    CommandEntry::DriverWorker,
                    'session run',
                    new RunSessionCommand($request->id),
                );
            }
        } catch (Throwable $failure) {
            $commands->runAsJournal(
                CommandEntry::DriverWorker,
                'failed session run',
                new FailDeliveriesCommand($request->agentId),
            );

            $commands->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($request->id));

            throw $failure;
        }
    }
}
