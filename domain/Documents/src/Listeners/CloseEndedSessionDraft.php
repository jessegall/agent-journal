<?php

declare(strict_types=1);

namespace Domain\Documents\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionProvenance;
use App\Sessions\Events\SessionClosed;
use Domain\Documents\Concerns\ClosesDrafts;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\RequestEditor;

/**
 * Closes the draft an agent held in a session that ended (an author holds one draft at a time), inside the transaction
 * that ends it: a changed draft
 * becomes the next revision under that agent, an unchanged one leaves none. A failure here rolls the ending back.
 */
#[InCommandTransaction]
final readonly class CloseEndedSessionDraft implements Listener
{
    use ClosesDrafts;

    public function __construct(
        private RequestEditor $editors,
        private CurrentSession $currentSession,
        private SessionProvenance $provenance,
    ) {}

    public function handle(SessionClosed $event): void
    {
        $drafts = DocumentDraft::query()->loadingDocument()->heldByAgent($event->agentId);
        $draft = $this->provenance->fromSession($drafts, $event->sessionId)->first();

        if ($draft === null) {
            return;
        }

        $this->closeEndedDraft($draft);
    }
}
