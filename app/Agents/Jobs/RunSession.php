<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\ResumeAgent\ResumeAgentCommand;
use App\Agents\Commands\RunSession\RunSessionCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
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
     * A run is tried once: a retry would send the agent its prompt again, after its messages were given up on.
     */
    public int $tries = 1;

    public function __construct(public readonly string $agentId, public readonly string $prompt) {}

    /**
     * A run that fails gives up on the messages it was to deliver, so their senders see it and can send them again.
     */
    public function handle(JournalCommands $commands): void
    {
        try {
            // An agent whose session was ended starts a new one like it; the turn shows as starting while its
            // container is made, each in a commit of its own.
            $commands->runAsJournal(
                CommandEntry::DriverWorker,
                'session resume',
                new ResumeAgentCommand($this->agentId),
            );

            $commands->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($this->agentId));

            $commands->runAsJournal(
                CommandEntry::DriverWorker,
                'session run',
                new RunSessionCommand($this->agentId, $this->prompt),
            );
        } catch (Throwable $failure) {
            $commands->runAsJournal(
                CommandEntry::DriverWorker,
                'failed session run',
                new FailDeliveriesCommand($this->agentId),
            );

            $commands->runAsJournal(CommandEntry::DriverWorker, 'turn failure', new FailTurnCommand($this->agentId));

            throw $failure;
        }
    }
}
