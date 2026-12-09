<?php

declare(strict_types=1);

namespace Domain\Documents\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Sessions\Events\SessionClosed;
use Domain\Documents\Commands\CloseEndedSessionDraft\CloseEndedSessionDraftCommand;

/**
 * Closes the draft an agent held in a session that ended, inside the transaction that ends it, through the command
 * that does; a failure there rolls the ending back.
 */
#[InCommandTransaction]
final readonly class CloseEndedSessionDraft implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(SessionClosed $event): void
    {
        $this->commands->run(new CloseEndedSessionDraftCommand($event->agentId, $event->sessionId));
    }
}
