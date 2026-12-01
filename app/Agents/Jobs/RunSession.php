<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\Commands\RunSession\RunSessionCommand;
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

            throw $failure;
        }
    }
}
