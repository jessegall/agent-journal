<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Sessions\Commands\StopRevokedSessions\StopRevokedSessionsCommand;
use Domain\Profiles\Events\ProfileRevisionRevoked;

/**
 * Once a profile revision's retirement commits, the sessions started from it stop.
 *
 * @deprecated
 */
final readonly class StopRevokedSession implements Listener
{
    public function __construct(private JournalCommandDispatcher $commands) {}

    public function handle(ProfileRevisionRevoked $event): void
    {
        $this->commands->run('retired profile revision', new StopRevokedSessionsCommand($event->key, $event->revision));
    }
}
