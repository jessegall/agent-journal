<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Agents\Events\AgentStopped;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\RequestKey;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Messages\Commands\NotifyParentOfStop\NotifyParentOfStopCommand;

/**
 * When a child agent stops, the journal notifies its parent once, in the parent's own inbox, so the notice wakes it like
 * any message and never reads as something the child wrote; a root agent has no parent to notify.
 */
#[InCommandTransaction]
final readonly class NotifyParentOfAgentStop implements Listener
{
    public function __construct(private JournalCommandDispatcher $commands, private RequestKey $keys) {}

    public function handle(AgentStopped $event): void
    {
        if ($event->parentAgentId === null) {
            return;
        }

        $notice = new NotifyParentOfStopCommand($event->parentAgentId, $event->agentId, $event->sessionId);

        $this->keys->forChild("agent-stopped-{$event->stopId}", fn () => $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'child stopped',
            $notice,
        ));
    }
}
