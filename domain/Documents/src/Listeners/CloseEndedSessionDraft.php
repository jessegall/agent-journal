<?php

declare(strict_types=1);

namespace Domain\Documents\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Sessions\Contracts\SessionOriginProvider;
use App\Sessions\Events\SessionClosed;
use Domain\Documents\Commands\CloseEndedSessionDraft\CloseEndedSessionDraftCommand;
use Domain\Documents\Models\DocumentDraft;

/**
 * Finds the draft an agent held in a session that ended and closes it, inside the transaction that ends it, through
 * the command that does; a failure there rolls the ending back.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class CloseEndedSessionDraft implements Listener
{
    public function __construct(private CommandBus $commands, private SessionOriginProvider $origin) {}

    public function handle(SessionClosed $event): void
    {
        $drafts = DocumentDraft::query()->heldByAgent($event->agentId);
        $draft = $this->origin->fromSession($drafts, $event->sessionId)->first();

        if ($draft === null) {
            return;
        }

        $this->commands->run(new CloseEndedSessionDraftCommand($draft->document_id));
    }
}
