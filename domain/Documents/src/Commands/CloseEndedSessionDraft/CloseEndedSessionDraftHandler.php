<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseEndedSessionDraft;

use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\ClosesDrafts;
use Domain\Documents\Support\RequestEditor;
use PhpOption\Option;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;

/**
 * Closes the draft the agent held in the session that ended, when it held one.
 */
final readonly class CloseEndedSessionDraftHandler extends DocumentCommandHandler
{
    use ClosesDrafts;

    /**
     * @param  DocumentResolver<Option<Document>>  $held
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('draft'), Scoped(DocumentResolver::WITH_DRAFT_HELD_BY, 'author', reset: true)]
        private DocumentResolver $held,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private CurrentSession $currentSession,
        private SessionProvenance $provenance,

    ) {}

    public function handle(CloseEndedSessionDraftCommand $command): void
    {
        $held = $this->held->resolve()->filter(fn (Document $document) => $this->isHeldIn($document, $command->sessionId));

        if ($held->isEmpty()) {
            return;
        }

        $this->closeEndedDraft($held->get()->draft);
    }

    /**
     * Whether the document's draft was opened in the session; an agent holds one draft at a time.
     */
    private function isHeldIn(Document $document, string $sessionId): bool
    {
        return $this->provenance->fromSession($document->draft()->getQuery(), $sessionId)->exists();
    }
}
