<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Sessions\Commands\StopRevokedSessions\StopRevokedSessionsCommand;
use Domain\Profiles\Events\ProfileRevisionRevoked;

/**
 * Once a profile revision's retirement commits, the sessions started from it stop.
 */
final readonly class StopRevokedSession implements Listener
{
    public function __construct(private JournalCommandDispatcher $commands) {}

    public function handle(ProfileRevisionRevoked $event): void
    {
        $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'retired profile revision',
            new StopRevokedSessionsCommand($event->key, $event->revision),
        );
    }
}
