<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseEndedSessionDraft;

use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\ClosesDrafts;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RequestEditor;

/**
 * Closes the document's open draft, when it still has one.
 */
final readonly class CloseEndedSessionDraftHandler extends DocumentCommandHandler
{
    use ClosesDrafts;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('draft')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private CurrentSession $currentSession,

    ) {}

    public function handle(CloseEndedSessionDraftCommand $command): void
    {
        $draft = $this->document->resolve()->draft;

        if ($draft === null) {
            return;
        }

        $this->closeEndedDraft($draft);
    }
}
